<?php

namespace Modules\Theme\App\Services;

use Illuminate\Support\Facades\DB;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\Theme;
use Modules\Theme\App\Models\StoreThemeSetting;

class ThemeManagerService
{
    public function activateForStore(Theme $theme, Store $store): void
    {
        if (!$theme->isStorefront()) {
            throw new \InvalidArgumentException(__('theme::theme.admin_theme_activate_via_settings'));
        }

        $store->update(['storefront_theme' => $theme->name]);
    }

    public function deactivateFromStore(Store $store): void
    {
        $store->update(['storefront_theme' => null]);
    }

    public function deleteTheme(Theme $theme): void
    {
        if ($theme->isDefaultStorefront()) {
            throw new \InvalidArgumentException(__('theme::theme.cannot_delete_default'));
        }

        $activeStores = Store::where('storefront_theme', $theme->name)->count();
        if ($activeStores > 0) {
            throw new \InvalidArgumentException(__('theme::theme.cannot_delete_active'));
        }

        DB::transaction(function () use ($theme) {
            StoreThemeSetting::where('theme', $theme->name)->delete();
            $theme->delete();

            $path = base_path('themes') . '/' . $theme->path;
            if (is_dir($path)) {
                \Illuminate\Support\Facades\File::deleteDirectory($path);
            }
        });
    }

    public function getCustomizerSettings(int $storeId, string $themeSlug): array
    {
        $setting = StoreThemeSetting::where('store_id', $storeId)
            ->where('theme', $themeSlug)
            ->first();

        $defaults = $this->defaultCustomizerSettings();
        return array_merge($defaults, $setting?->settings ?? []);
    }

    public function saveCustomizerSettings(int $storeId, string $themeSlug, array $settings): void
    {
        StoreThemeSetting::updateOrCreate(
            ['store_id' => $storeId, 'theme' => $themeSlug],
            ['settings' => $settings]
        );
    }

    public function defaultCustomizerSettings(): array
    {
        return [
            'logo' => null,
            'favicon' => null,
            'primary_color' => '#0d6efd',
            'secondary_color' => '#6c757d',
            'heading_font' => null,
            'body_font' => null,
            'header_style' => 'default',
            'footer_style' => 'default',
        ];
    }

    public function getAdminTheme(): string
    {
        $row = DB::table('settings')
            ->where('group', 'admin_appearance')
            ->where('name', 'admin_theme')
            ->first();

        return $row ? json_decode($row->payload, true) : 'admin-default';
    }

    public function getAdminThemeSettings(): array
    {
        $row = DB::table('settings')
            ->where('group', 'admin_appearance')
            ->where('name', 'admin_theme_settings')
            ->first();

        return $row ? (json_decode($row->payload, true) ?? []) : [];
    }

    public function setAdminTheme(string $themeSlug): void
    {
        DB::table('settings')
            ->where('group', 'admin_appearance')
            ->where('name', 'admin_theme')
            ->update(['payload' => json_encode($themeSlug), 'updated_at' => now()]);
    }

    public function setAdminThemeSettings(array $settings): void
    {
        $exists = DB::table('settings')
            ->where('group', 'admin_appearance')
            ->where('name', 'admin_theme_settings')
            ->exists();

        if ($exists) {
            DB::table('settings')
                ->where('group', 'admin_appearance')
                ->where('name', 'admin_theme_settings')
                ->update(['payload' => json_encode($settings), 'updated_at' => now()]);
        } else {
            DB::table('settings')->insert([
                'group' => 'admin_appearance',
                'name' => 'admin_theme_settings',
                'payload' => json_encode($settings),
                'locked' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
