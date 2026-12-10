<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Spatie\Activitylog\Models\Activity;

class AuditSanitizer
{
    /**
     * Sensitive attribute keys whose raw values must never be persisted in the audit log.
     *
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'cip',
        'token',
        'secret',
    ];

    /**
     * Sanitize sensitive fields and enrich request metadata (IP, browser) before saving an activity.
     */
    public static function prepare(Activity $activity): void
    {
        $properties = $activity->properties instanceof Collection
            ? $activity->properties->toArray()
            : (is_array($activity->properties) ? $activity->properties : []);

        $sanitized = self::redactRecursive($properties);

        if (! app()->runningInConsole() || request()->hasHeader('User-Agent') || request()->ip() !== null) {
            $request = request();

            if (! array_key_exists('ip', $sanitized) && $request->ip() !== null) {
                $sanitized['ip'] = $request->ip();
            }

            if (! array_key_exists('user_agent', $sanitized) && $request->userAgent() !== null) {
                $sanitized['user_agent'] = $request->userAgent();
            }
        }

        $activity->properties = collect($sanitized);
    }

    /**
     * Recursively replace sensitive attribute values with "modifié".
     *
     * @param  array<string|int, mixed>  $data
     * @return array<string|int, mixed>
     */
    private static function redactRecursive(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                $data[$key] = 'modifié';

                continue;
            }

            if (is_array($value)) {
                $data[$key] = self::redactRecursive($value);
            }
        }

        return $data;
    }
}
