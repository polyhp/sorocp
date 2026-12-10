<?php

namespace App\Services;

use App\Models\Dossier;
use App\Models\DossierAvis;
use Illuminate\Support\Facades\Cache;
use Throwable;

class StaticMapService
{
    /**
     * Render and cache a lightweight PNG static map (data URI) plotting client, guarantor, and visit GPS pins.
     */
    public function buildForDossier(Dossier $dossier, ?DossierAvis $visiteAvis = null): ?string
    {
        $points = [];

        $clientLoc = $dossier->client?->localisation;
        if ($clientLoc && $clientLoc->latitude && $clientLoc->longitude) {
            $points['client'] = [
                'lat' => (float) $clientLoc->latitude,
                'lng' => (float) $clientLoc->longitude,
                'code' => 'C',
                'color' => [0, 82, 53],
            ];
        }

        $garantLoc = $dossier->garant?->localisation;
        if ($garantLoc && $garantLoc->latitude && $garantLoc->longitude) {
            $points['garant'] = [
                'lat' => (float) $garantLoc->latitude,
                'lng' => (float) $garantLoc->longitude,
                'code' => 'G',
                'color' => [55, 48, 163],
            ];
        }

        if ($visiteAvis && $visiteAvis->gps_visite_lat && $visiteAvis->gps_visite_lng) {
            $points['visite'] = [
                'lat' => (float) $visiteAvis->gps_visite_lat,
                'lng' => (float) $visiteAvis->gps_visite_lng,
                'code' => 'V',
                'color' => [185, 28, 28],
            ];
        }

        if ($points === []) {
            return null;
        }

        $signature = md5(json_encode([
            'points' => array_map(fn ($p) => [round($p['lat'], 6), round($p['lng'], 6)], $points),
            'ecart' => $visiteAvis?->distance_ecart_metres,
        ]) ?: '');

        $cacheKey = "soroc:static_map:{$signature}";

        try {
            $cached = Cache::get($cacheKey);
            if (is_string($cached) && str_starts_with($cached, 'data:image/png;base64,')) {
                return $cached;
            }
        } catch (Throwable) {
        }

        $dataUri = $this->renderPngDataUri($points, $visiteAvis?->distance_ecart_metres);

        if ($dataUri !== null) {
            try {
                Cache::put($cacheKey, $dataUri, now()->addDays(7));
            } catch (Throwable) {
            }
        }

        return $dataUri;
    }

    /**
     * @param  array<string, array{lat: float, lng: float, code: string, color: array{int, int, int}}>  $points
     */
    private function renderPngDataUri(array $points, ?int $distanceMeters = null): ?string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return null;
        }

        $w = 460;
        $h = 190;
        $img = imagecreatetruecolor($w, $h);
        if ($img === false) {
            return null;
        }

        $bg = imagecolorallocate($img, 244, 248, 246);
        $grid = imagecolorallocate($img, 218, 228, 223);
        $border = imagecolorallocate($img, 180, 198, 190);
        $textDark = imagecolorallocate($img, 31, 41, 55);
        $white = imagecolorallocate($img, 255, 255, 255);
        $lineRed = imagecolorallocate($img, 220, 38, 38);

        imagefilledrectangle($img, 0, 0, $w, $h, $bg);

        for ($x = 30; $x < $w; $x += 40) {
            imageline($img, $x, 0, $x, $h, $grid);
        }
        for ($y = 25; $y < $h; $y += 35) {
            imageline($img, 0, $y, $w, $y, $grid);
        }
        imagerectangle($img, 0, 0, $w - 1, $h - 1, $border);

        $lats = array_column($points, 'lat');
        $lngs = array_column($points, 'lng');
        $minLat = min($lats);
        $maxLat = max($lats);
        $minLng = min($lngs);
        $maxLng = max($lngs);

        $latSpan = max(0.0025, ($maxLat - $minLat) * 1.4);
        $lngSpan = max(0.0025, ($maxLng - $minLng) * 1.4);
        $centerLat = ($minLat + $maxLat) / 2;
        $centerLng = ($minLng + $maxLng) / 2;

        $padX = 48;
        $padY = 34;
        $plotW = $w - ($padX * 2);
        $plotH = $h - ($padY * 2) - 18;

        $project = function (float $lat, float $lng) use ($centerLat, $centerLng, $latSpan, $lngSpan, $padX, $padY, $plotW, $plotH): array {
            $nx = ($lng - ($centerLng - $lngSpan / 2)) / $lngSpan;
            $ny = 1 - (($lat - ($centerLat - $latSpan / 2)) / $latSpan);

            return [
                (int) round($padX + max(0, min(1, $nx)) * $plotW),
                (int) round($padY + max(0, min(1, $ny)) * $plotH),
            ];
        };

        $projected = [];
        foreach ($points as $key => $point) {
            $projected[$key] = $project($point['lat'], $point['lng']);
        }

        if (isset($projected['client'], $projected['visite'])) {
            imagedashedline(
                $img,
                $projected['client'][0],
                $projected['client'][1],
                $projected['visite'][0],
                $projected['visite'][1],
                $lineRed
            );
        }

        foreach ($points as $key => $point) {
            [$px, $py] = $projected[$key];
            $col = imagecolorallocate($img, $point['color'][0], $point['color'][1], $point['color'][2]);
            imagefilledellipse($img, $px, $py, 20, 20, $col);
            imageellipse($img, $px, $py, 20, 20, $white);
            imagestring($img, 3, $px - 3, $py - 7, $point['code'], $white);
        }

        $legend = 'C: Client   G: Garant   V: Visite GPS';
        if ($distanceMeters !== null) {
            $legend .= "   |   Ecart: {$distanceMeters} m";
        }
        imagefilledrectangle($img, 1, $h - 22, $w - 2, $h - 2, $white);
        imagestring($img, 2, 10, $h - 17, $legend, $textDark);

        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);

        if (! is_string($png) || $png === '') {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($png);
    }
}
