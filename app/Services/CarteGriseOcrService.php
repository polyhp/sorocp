<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class CarteGriseOcrService
{
    public const HASH_CACHE_PREFIX = 'soroc:ocr:carte_grise:hash:';

    public const JOB_CACHE_PREFIX = 'soroc:ocr:carte_grise:job:';

    /**
     * Extract motorcycle registration plate and chassis number from carte grise image bytes via Gemini Vision.
     *
     * @return array{
     *     status: string,
     *     immatriculation: string|null,
     *     numero_chassis: string|null,
     *     sha256: string,
     *     cached: bool,
     *     message: string
     * }
     */
    public function extractFromImageBytes(string $bytes, string $mimeType = 'image/jpeg', ?int $userId = null): array
    {
        $sha256 = hash('sha256', $bytes);
        $cacheKey = self::HASH_CACHE_PREFIX.$sha256;

        // Cache par hash d'image pour éviter tout appel redondant à Gemini Vision
        try {
            $cached = Cache::get($cacheKey);
            if (is_array($cached) && isset($cached['status'])) {
                return array_merge($cached, [
                    'sha256' => $sha256,
                    'cached' => true,
                ]);
            }
        } catch (Throwable) {
        }

        $apiKey = trim((string) config('services.gemini.api_key', ''));

        if ($apiKey === '') {
            return $this->result(
                status: 'unavailable',
                sha256: $sha256,
                message: 'Extraction OCR indisponible (clé Gemini non configurée). Veuillez saisir les informations manuellement.',
            );
        }

        $rateLimitKey = 'soroc:ocr:rate:'.($userId ?? 'system');
        $maxAttempts = max(1, (int) config('services.gemini.rate_limit_per_minute', 15));

        if (RateLimiter::tooManyAttempts($rateLimitKey, $maxAttempts)) {
            $retryAfter = RateLimiter::availableIn($rateLimitKey);

            return $this->result(
                status: 'rate_limited',
                sha256: $sha256,
                message: "Limite de requêtes OCR atteinte. Réessayez dans {$retryAfter} s ou saisissez les champs manuellement.",
            );
        }

        RateLimiter::hit($rateLimitKey, 60);

        $model = trim((string) config('services.gemini.model', 'gemini-2.5-flash'));
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $timeout = max(3, (int) config('services.gemini.timeout_seconds', 15));
        $normalizedMime = $this->normalizeMimeType($mimeType);

        $prompt = implode(' ', [
            'Tu es un assistant OCR spécialisé sur les cartes grises de motos au Bénin.',
            'Analyse cette photo de carte grise et extrais uniquement deux champs :',
            '1) "immatriculation" (plaque d\'immatriculation de la moto, en majuscules sans espaces superflus),',
            '2) "numero_chassis" (numéro de châssis / VIN / numéro de série du cadre, en majuscules sans espaces).',
            'Retourne uniquement un objet JSON valide avec ces deux clés exactes.',
            'Si un champ est illisible ou absent, mets null pour ce champ.',
        ]);

        try {
            $response = Http::timeout($timeout)
                ->connectTimeout(min(5, $timeout))
                ->acceptJson()
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->post("{$baseUrl}/models/{$model}:generateContent", [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $prompt],
                                [
                                    'inline_data' => [
                                        'mime_type' => $normalizedMime,
                                        'data' => base64_encode($bytes),
                                    ],
                                ],
                            ],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.1,
                        'responseMimeType' => 'application/json',
                    ],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Gemini Vision OCR timeout ou erreur réseau', [
                'sha256' => $sha256,
                'error' => $e->getMessage(),
            ]);

            return $this->result(
                status: 'failed',
                sha256: $sha256,
                message: 'Délai dépassé lors de la lecture automatique de la carte grise. Vous pouvez continuer la saisie manuellement.',
            );
        } catch (Throwable $e) {
            Log::warning('Gemini Vision OCR exception', [
                'sha256' => $sha256,
                'error' => $e->getMessage(),
            ]);

            return $this->result(
                status: 'failed',
                sha256: $sha256,
                message: 'Erreur lors de la lecture automatique de la carte grise. Veuillez vérifier ou saisir manuellement.',
            );
        }

        if ($response->status() === 429) {
            return $this->result(
                status: 'rate_limited',
                sha256: $sha256,
                message: 'Quota OCR temporairement saturé côté Gemini. Veuillez saisir la plaque et le châssis manuellement.',
            );
        }

        if (! $response->successful()) {
            Log::warning('Gemini Vision OCR réponse HTTP non valide', [
                'sha256' => $sha256,
                'http_status' => $response->status(),
            ]);

            return $this->result(
                status: 'failed',
                sha256: $sha256,
                message: 'Le service OCR n\'a pas pu lire la carte grise. Saisissez les champs manuellement.',
            );
        }

        $parsed = $this->parseGeminiPayload((array) $response->json());

        if ($parsed === null) {
            return $this->result(
                status: 'failed',
                sha256: $sha256,
                message: 'Réponse OCR illisible. Veuillez saisir la plaque et le châssis manuellement.',
            );
        }

        $immatriculation = $this->normalizeFieldValue($parsed['immatriculation'] ?? null);
        $numeroChassis = $this->normalizeFieldValue($parsed['numero_chassis'] ?? null);

        $status = ($immatriculation !== null || $numeroChassis !== null) ? 'completed' : 'empty';
        $message = $status === 'completed'
            ? 'Plaque et/ou châssis pré-remplis depuis la carte grise — valeurs marquées « à vérifier ».'
            : 'Aucun numéro lisible détecté sur cette image. Veuillez saisir manuellement.';

        $result = $this->result(
            status: $status,
            immatriculation: $immatriculation,
            numeroChassis: $numeroChassis,
            sha256: $sha256,
            message: $message,
        );

        try {
            Cache::put($cacheKey, $result, now()->addDays(30));
        } catch (Throwable) {
        }

        return $result;
    }

    /**
     * Store or retrieve job state for asynchronous Livewire polling.
     *
     * @param  array<string, mixed>  $state
     */
    public static function putJobState(string $ocrToken, array $state): void
    {
        try {
            Cache::put(self::JOB_CACHE_PREFIX.$ocrToken, $state, now()->addHour());
        } catch (Throwable) {
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function getJobState(string $ocrToken): ?array
    {
        try {
            $state = Cache::get(self::JOB_CACHE_PREFIX.$ocrToken);

            return is_array($state) ? $state : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function parseGeminiPayload(array $payload): ?array
    {
        $rawText = (string) data_get($payload, 'candidates.0.content.parts.0.text', '');

        if (trim($rawText) === '') {
            return null;
        }

        $clean = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', trim($rawText));
        $decoded = json_decode((string) $clean, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function normalizeFieldValue(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = strtoupper(trim(preg_replace('/\s+/', '', (string) $value) ?? ''));

        if ($trimmed === '' || in_array($trimmed, ['NULL', 'N/A', 'NA', 'NONE', 'INCONNU', '-'], true)) {
            return null;
        }

        return mb_substr($trimmed, 0, 80);
    }

    private function normalizeMimeType(string $mime): string
    {
        $lower = strtolower(trim($mime));

        return in_array($lower, ['image/jpeg', 'image/png', 'image/webp'], true)
            ? $lower
            : 'image/jpeg';
    }

    /**
     * @return array{
     *     status: string,
     *     immatriculation: string|null,
     *     numero_chassis: string|null,
     *     sha256: string,
     *     cached: bool,
     *     message: string
     * }
     */
    private function result(
        string $status,
        string $sha256,
        string $message,
        ?string $immatriculation = null,
        ?string $numeroChassis = null,
        bool $cached = false,
    ): array {
        return [
            'status' => $status,
            'immatriculation' => $immatriculation,
            'numero_chassis' => $numeroChassis,
            'sha256' => $sha256,
            'cached' => $cached,
            'message' => $message,
        ];
    }
}
