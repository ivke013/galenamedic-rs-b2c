<?php

if (! function_exists('user_can_access_admin')) {
    /**
     * Whether the user is allowed to access the admin panel (/dashboard, /admin/*).
     * Used for redirect-after-login and for middleware that blocks customers from admin.
     *
     * @param  \Illuminate\Contracts\Auth\Authenticatable|null  $user
     */
    function user_can_access_admin($user): bool
    {
        if (! $user) {
            return false;
        }
        if (! method_exists($user, 'hasRole') || ! method_exists($user, 'can')) {
            return false;
        }

        return $user->hasRole(['Super Admin', 'Manager']) || $user->can('users.view');
    }
}

if (! function_exists('clean_filter_query')) {
    /**
     * Remove empty values and optionally specific keys from query array for URL building.
     *
     * @param  array<string, mixed>  $query
     * @param  array<string>  $excludeKeys  Keys to remove (e.g. ['price_min', 'price_max'])
     */
    function clean_filter_query(array $query, array $excludeKeys = []): array
    {
        $out = [];
        foreach ($query as $k => $v) {
            if (in_array($k, $excludeKeys, true)) {
                continue;
            }
            $arr = is_array($v) ? $v : [$v];
            $filtered = array_values(array_filter($arr, fn ($vv) => $vv !== '' && $vv !== null && trim((string) $vv) !== ''));
            if ($filtered !== []) {
                $out[$k] = count($filtered) === 1 ? $filtered[0] : $filtered;
            }
        }

        return $out;
    }
}

if (! function_exists('current_theme_asset_url')) {
    /**
     * URL for the current theme's assets (served via ThemeAssetController from themes/ when not in public).
     */
    function current_theme_asset_url(string $path): string
    {
        $path = ltrim($path, '/');
        $theme = \Igaster\LaravelTheme\Facades\Theme::get();
        $config = config('themes.themes.'.$theme, []);
        $assetPath = $config['asset-path'] ?? $theme.'/assets';
        $fullPath = $assetPath.'/'.$path;
        if (str_starts_with($assetPath, 'storefront/')) {
            $routePath = substr($assetPath, strlen('storefront/')).'/'.$path;

            return route('theme.assets', ['path' => ltrim($routePath, '/')]);
        }

        return url($fullPath);
    }
}
