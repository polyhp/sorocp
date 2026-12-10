<?php

namespace App\Support;

use App\Models\ContractType;
use App\Models\Dossier;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class SorocCache
{
    public const CONTRACT_TYPES_KEY = 'soroc:contract_types:all:v2';

    public const ACTIVE_CONTRACT_TYPES_KEY = 'soroc:contract_types:active:v2';

    public const DOSSIER_STATUT_COUNTS_KEY = 'soroc:dossiers:statut_counts';

    public const AUDIT_USERS_KEY = 'soroc:users:audit_list:v2';

    public const USER_NAMES_KEY = 'soroc:users:names_map';

    public const MENU_VERSION_KEY = 'soroc:menu:version';

    /**
     * Retrieve all contract types ordered by duration, cached as plain arrays for safe Laravel 13 serialization.
     *
     * @return Collection<int, ContractType>
     */
    public static function contractTypes(): Collection
    {
        $rows = self::rememberArray(
            self::CONTRACT_TYPES_KEY,
            now()->addHour(),
            fn (): array => ContractType::query()
                ->orderBy('duree_mois')
                ->get()
                ->map(fn (ContractType $type): array => $type->getAttributes())
                ->all()
        );

        return ContractType::hydrate($rows);
    }

    /**
     * Retrieve active contract types ordered by duration, cached as plain arrays.
     *
     * @return Collection<int, ContractType>
     */
    public static function activeContractTypes(): Collection
    {
        $rows = self::rememberArray(
            self::ACTIVE_CONTRACT_TYPES_KEY,
            now()->addHour(),
            fn (): array => self::contractTypes()
                ->where('est_actif', true)
                ->values()
                ->map(fn (ContractType $type): array => $type->getAttributes())
                ->all()
        );

        return ContractType::hydrate($rows);
    }

    /**
     * Retrieve [id => libelle] contract type labels map.
     *
     * @return array<int, string>
     */
    public static function contractTypeNames(): array
    {
        return self::contractTypes()->pluck('libelle', 'id')->all();
    }

    /**
     * Retrieve dossier totals grouped by status, cached briefly and invalidated on dossier updates.
     *
     * @return array<string, int>
     */
    public static function dossierStatutCounts(): array
    {
        return self::rememberArray(
            self::DOSSIER_STATUT_COUNTS_KEY,
            now()->addMinutes(5),
            fn (): array => Dossier::withoutRoleScope()
                ->selectRaw('statut, COUNT(*) as total')
                ->groupBy('statut')
                ->pluck('total', 'statut')
                ->map(fn ($total): int => (int) $total)
                ->all()
        );
    }

    /**
     * Retrieve lightweight [id, name, email] users list for audit filtering.
     *
     * @return Collection<int, User>
     */
    public static function auditUsers(): Collection
    {
        $rows = self::rememberArray(
            self::AUDIT_USERS_KEY,
            now()->addMinutes(15),
            fn (): array => User::query()
                ->orderBy('name')
                ->get(['id', 'name', 'email'])
                ->map(fn (User $user): array => $user->getAttributes())
                ->all()
        );

        return User::hydrate($rows);
    }

    /**
     * Retrieve [id => name] map for human-readable audit formatting.
     *
     * @return array<int, string>
     */
    public static function userNames(): array
    {
        return self::rememberArray(
            self::USER_NAMES_KEY,
            now()->addMinutes(15),
            fn (): array => self::auditUsers()->pluck('name', 'id')->all()
        );
    }

    /**
     * Cache user-scoped navigation skeleton keyed by user ID and shared menu version.
     *
     * @template T of array
     *
     * @param  Closure(): T  $resolver
     * @return T
     */
    public static function rememberUserMenu(int $userId, Closure $resolver): array
    {
        $version = (int) self::getSafe(self::MENU_VERSION_KEY, 1);

        return self::rememberArray(
            "soroc:menu:user:{$userId}:v{$version}",
            now()->addMinutes(15),
            $resolver
        );
    }

    public static function forgetContractTypes(): void
    {
        self::forgetSafe([
            self::CONTRACT_TYPES_KEY,
            self::ACTIVE_CONTRACT_TYPES_KEY,
        ]);
    }

    public static function forgetDossierCounts(): void
    {
        self::forgetSafe([self::DOSSIER_STATUT_COUNTS_KEY]);
    }

    public static function forgetUsersAndMenus(): void
    {
        self::forgetSafe([
            self::AUDIT_USERS_KEY,
            self::USER_NAMES_KEY,
        ]);

        self::bumpMenuVersion();
    }

    public static function bumpMenuVersion(): void
    {
        try {
            $next = ((int) Cache::get(self::MENU_VERSION_KEY, 1)) + 1;
            Cache::forever(self::MENU_VERSION_KEY, $next);
        } catch (\Throwable) {
            // Silently ignore transient cache backend failure
        }
    }

    /**
     * Remember strictly array-typed payloads so `serializable_classes => false` never yields __PHP_Incomplete_Class.
     *
     * @param  Closure(): array<mixed, mixed>  $callback
     * @return array<mixed, mixed>
     */
    private static function rememberArray(string $key, \DateTimeInterface $ttl, Closure $callback): array
    {
        try {
            $cached = Cache::get($key);

            if (is_array($cached)) {
                return $cached;
            }

            $fresh = $callback();
            Cache::put($key, $fresh, $ttl);

            return $fresh;
        } catch (\Throwable) {
            return $callback();
        }
    }

    private static function getSafe(string $key, mixed $default): mixed
    {
        try {
            return Cache::get($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }

    /**
     * @param  array<int, string>  $keys
     */
    private static function forgetSafe(array $keys): void
    {
        try {
            foreach ($keys as $key) {
                Cache::forget($key);
            }
        } catch (\Throwable) {
            // Silently ignore transient cache backend failure
        }
    }
}
