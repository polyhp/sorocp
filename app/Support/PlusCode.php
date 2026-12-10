<?php

namespace App\Support;

/**
 * Standard Open Location Code (Plus Code) encoder/decoder (Apache 2.0).
 * Generates compact unique map codes (e.g. "6FR59C43+7M") from GPS coordinates and decodes them back.
 */
final class PlusCode
{
    private const ALPHABET = '23456789CFGHJMPQRVWX';

    private const BASE = 20;

    private const SEPARATOR = '+';

    private const SEPARATOR_POSITION = 8;

    private const PAIR_CODE_LENGTH = 10;

    private const PAIR_RESOLUTIONS = [20.0, 1.0, 0.05, 0.0025, 0.000125];

    private const GRID_ROWS = 5;

    private const GRID_COLUMNS = 4;

    public static function encode(float $latitude, float $longitude, int $codeLength = 10): string
    {
        $lat = self::clipLatitude($latitude);
        $lng = self::normalizeLongitude($longitude);

        if ($lat === 90.0) {
            $lat -= self::computeLatitudePrecision($codeLength);
        }

        $lat += 90.0;
        $lng += 180.0;

        $code = '';
        $latDigitValue = 20.0;
        $lngDigitValue = 20.0;

        for ($i = 0; $i < min($codeLength, self::PAIR_CODE_LENGTH); $i += 2) {
            $latDigit = (int) floor($lat / $latDigitValue);
            $lngDigit = (int) floor($lng / $lngDigitValue);

            $lat -= $latDigit * $latDigitValue;
            $lng -= $lngDigit * $lngDigitValue;

            $code .= self::ALPHABET[$latDigit].self::ALPHABET[$lngDigit];

            $latDigitValue /= self::BASE;
            $lngDigitValue /= self::BASE;

            if ($i + 2 === self::SEPARATOR_POSITION) {
                $code .= self::SEPARATOR;
            }
        }

        if ($codeLength > self::PAIR_CODE_LENGTH) {
            $latPlace = self::PAIR_RESOLUTIONS[4];
            $lngPlace = self::PAIR_RESOLUTIONS[4];

            for ($i = self::PAIR_CODE_LENGTH; $i < $codeLength; $i++) {
                $latPlace /= self::GRID_ROWS;
                $lngPlace /= self::GRID_COLUMNS;

                $row = min(self::GRID_ROWS - 1, (int) floor($lat / $latPlace));
                $col = min(self::GRID_COLUMNS - 1, (int) floor($lng / $lngPlace));

                $lat -= $row * $latPlace;
                $lng -= $col * $lngPlace;

                $code .= self::ALPHABET[$row * self::GRID_COLUMNS + $col];
            }
        }

        return $code;
    }

    /**
     * Decode a full Plus Code (e.g. "6FR59C43+7M") into center ['latitude' => float, 'longitude' => float].
     *
     * @return array{latitude: float, longitude: float}|null
     */
    public static function decode(?string $code): ?array
    {
        if (! is_string($code)) {
            return null;
        }

        $clean = strtoupper(trim($code));
        $sepPos = strpos($clean, self::SEPARATOR);

        if ($sepPos !== self::SEPARATOR_POSITION) {
            return null;
        }

        $stripped = str_replace(self::SEPARATOR, '', $clean);
        $len = strlen($stripped);

        if ($len < 10 || $len > 15) {
            return null;
        }

        for ($i = 0; $i < $len; $i++) {
            if (strpos(self::ALPHABET, $stripped[$i]) === false) {
                return null;
            }
        }

        $latLo = -90.0;
        $lngLo = -180.0;
        $latPlace = 20.0;
        $lngPlace = 20.0;

        $pairLen = min($len, self::PAIR_CODE_LENGTH);
        for ($i = 0; $i < $pairLen; $i += 2) {
            $latDigit = strpos(self::ALPHABET, $stripped[$i]);
            $lngDigit = strpos(self::ALPHABET, $stripped[$i + 1]);

            $latLo += $latDigit * $latPlace;
            $lngLo += $lngDigit * $lngPlace;

            $latPlace /= self::BASE;
            $lngPlace /= self::BASE;
        }

        $latHeight = $latPlace * self::BASE;
        $lngWidth = $lngPlace * self::BASE;

        if ($len > self::PAIR_CODE_LENGTH) {
            for ($i = self::PAIR_CODE_LENGTH; $i < $len; $i++) {
                $digit = strpos(self::ALPHABET, $stripped[$i]);
                $row = intdiv($digit, self::GRID_COLUMNS);
                $col = $digit % self::GRID_COLUMNS;

                $latHeight /= self::GRID_ROWS;
                $lngWidth /= self::GRID_COLUMNS;

                $latLo += $row * $latHeight;
                $lngLo += $col * $lngWidth;
            }
        }

        return [
            'latitude' => round($latLo + ($latHeight / 2.0), 7),
            'longitude' => round($lngLo + ($lngWidth / 2.0), 7),
        ];
    }

    private static function clipLatitude(float $latitude): float
    {
        return min(90.0, max(-90.0, $latitude));
    }

    private static function normalizeLongitude(float $longitude): float
    {
        while ($longitude < -180.0) {
            $longitude += 360.0;
        }
        while ($longitude >= 180.0) {
            $longitude -= 360.0;
        }

        return $longitude;
    }

    private static function computeLatitudePrecision(int $codeLength): float
    {
        if ($codeLength <= self::PAIR_CODE_LENGTH) {
            return pow(self::BASE, floor($codeLength / -2 + 2));
        }

        return pow(self::BASE, -3) / pow(self::GRID_ROWS, $codeLength - self::PAIR_CODE_LENGTH);
    }
}
