<?php

namespace App\Services;

use App\Models\User;
use App\Support\SorocCache;
use Illuminate\Support\Facades\Route;

class MenuService
{
    /**
     * Return the flat map of all defined permissions [slug => label] from config/menu.php.
     *
     * @return array<string, string>
     */
    public static function allPermissions(): array
    {
        $permissions = [];

        foreach (config('menu.items', []) as $item) {
            if (! empty($item['permission'])) {
                $permissions[$item['permission']] = $item['label'];
            }

            foreach ($item['children'] ?? [] as $child) {
                if (! empty($child['permission'])) {
                    $permissions[$child['permission']] = $permissions[$child['permission']] ?? $child['label'];
                }

                foreach ($child['actions'] ?? [] as $actionKey => $actionLabel) {
                    $permissions[$actionKey] = $actionLabel;
                }
            }
        }

        return $permissions;
    }

    /**
     * Build the filtered navigation tree for the given user.
     * Any parent menu without authorized children is omitted.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $skeleton = SorocCache::rememberUserMenu((int) $user->id, function () use ($user): array {
            $filtered = [];

            foreach (config('menu.items', []) as $item) {
                $children = $item['children'] ?? [];

                if ($children === []) {
                    if ($this->userCanAccess($user, $item['permission'] ?? null)) {
                        $filtered[] = $this->formatSkeletonItem($item, []);
                    }

                    continue;
                }

                $visibleChildren = [];

                foreach ($children as $child) {
                    if ($this->userCanAccess($user, $child['permission'] ?? null)) {
                        $visibleChildren[] = $this->formatSkeletonItem($child, []);
                    }
                }

                if ($visibleChildren !== []) {
                    $filtered[] = $this->formatSkeletonItem($item, $visibleChildren);
                }
            }

            return $filtered;
        });

        $currentRoute = Route::currentRouteName();

        return array_map(fn (array $item): array => $this->hydrateActiveState($item, $currentRoute), $skeleton);
    }

    /**
     * Build breadcrumbs for the current route name from config/menu.php.
     *
     * @return array<int, array{label: string, url: string|null}>
     */
    public function breadcrumbs(?string $routeName): array
    {
        $trail = [
            ['label' => 'Accueil', 'url' => Route::has('dashboard') ? route('dashboard') : null],
        ];

        if (! $routeName || $routeName === 'dashboard') {
            return $trail;
        }

        if (str_starts_with($routeName, 'profile.')) {
            $trail[] = ['label' => 'Mon profil', 'url' => null];

            return $trail;
        }

        foreach (config('menu.items', []) as $item) {
            foreach ($item['children'] ?? [] as $child) {
                if ($this->matchesPatterns($routeName, $child['active'] ?? [])) {
                    $trail[] = ['label' => $item['label'], 'url' => null];
                    $trail[] = [
                        'label' => $child['label'],
                        'url' => (! empty($child['route']) && Route::has($child['route'])) ? route($child['route']) : null,
                    ];

                    if (str_ends_with($routeName, '.create')) {
                        $trail[] = ['label' => 'Créer', 'url' => null];
                    } elseif (str_ends_with($routeName, '.edit')) {
                        $trail[] = ['label' => 'Modifier', 'url' => null];
                    } elseif (str_ends_with($routeName, '.permissions.edit')) {
                        $trail[] = ['label' => 'Droits d\'accès', 'url' => null];
                    } elseif (str_ends_with($routeName, '.show')) {
                        $trail[] = ['label' => 'Détails', 'url' => null];
                    }

                    return $trail;
                }
            }
        }

        return $trail;
    }

    private function userCanAccess(User $user, ?string $permission): bool
    {
        if ($permission === null) {
            return true;
        }

        return $user->can($permission);
    }

    /**
     * @param  array<string, mixed>  $item
     * @param  array<int, array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    private function formatSkeletonItem(array $item, array $children): array
    {
        $routeName = $item['route'] ?? null;

        return [
            'key' => $item['key'],
            'label' => $item['label'],
            'icon' => $item['icon'] ?? null,
            'route' => $routeName,
            'href' => ($routeName && Route::has($routeName)) ? route($routeName) : '#',
            'active_patterns' => $item['active'] ?? [],
            'children' => $children,
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>
     */
    private function hydrateActiveState(array $item, ?string $currentRoute): array
    {
        $patterns = $item['active_patterns'] ?? [];
        unset($item['active_patterns']);

        $item['is_active'] = $currentRoute ? $this->matchesPatterns($currentRoute, $patterns) : false;
        $item['children'] = array_map(
            fn (array $child): array => $this->hydrateActiveState($child, $currentRoute),
            $item['children'] ?? []
        );

        return $item;
    }

    /**
     * @param  array<int, string>  $patterns
     */
    private function matchesPatterns(string $routeName, array $patterns): bool
    {
        foreach ($patterns as $pattern) {
            if (str($routeName)->is($pattern)) {
                return true;
            }
        }

        return false;
    }
}
