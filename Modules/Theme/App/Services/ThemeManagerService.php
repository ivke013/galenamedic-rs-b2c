<?php

namespace Modules\Theme\App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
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
            'custom_css' => '',
            'custom_js' => '',
        ];
    }

    public function getCustomCssForStore(?Store $store): string
    {
        if (!$store) {
            return '';
        }
        $themeSlug = $store->storefront_theme ?? Theme::getDefaultStorefrontSlug();
        $setting = StoreThemeSetting::where('store_id', $store->id)
            ->where('theme', $themeSlug)
            ->first();

        return $setting?->settings['custom_css'] ?? '';
    }

    public function getCustomJsForStore(?Store $store): string
    {
        if (!$store) {
            return '';
        }
        $themeSlug = $store->storefront_theme ?? Theme::getDefaultStorefrontSlug();
        $setting = StoreThemeSetting::where('store_id', $store->id)
            ->where('theme', $themeSlug)
            ->first();

        return $setting?->settings['custom_js'] ?? '';
    }

    public const SKELETON_SLUG = 'storefront-skeleton';

    public function createFromSkeleton(string $slug, string $title): Theme
    {
        $slug = Str::slug($slug);
        if (empty($slug)) {
            throw new \InvalidArgumentException(__('theme::theme.invalid_slug'));
        }
        if ($slug === self::SKELETON_SLUG) {
            throw new \InvalidArgumentException(__('theme::theme.skeleton_reserved'));
        }

        $skeletonPath = base_path('themes') . '/' . self::SKELETON_SLUG;
        $targetPath = base_path('themes') . '/' . $slug;

        if (!is_dir($skeletonPath)) {
            throw new \RuntimeException(__('theme::theme.skeleton_not_found'));
        }

        if (is_dir($targetPath)) {
            throw new \InvalidArgumentException(__('theme::theme.theme_exists', ['slug' => $slug]));
        }

        if (Theme::where('name', $slug)->exists()) {
            throw new \InvalidArgumentException(__('theme::theme.theme_exists', ['slug' => $slug]));
        }

        File::copyDirectory($skeletonPath, $targetPath);

        $themeJsonPath = $targetPath . '/theme.json';
        if (File::exists($themeJsonPath)) {
            $meta = json_decode(File::get($themeJsonPath), true);
            $meta['name'] = $slug;
            $meta['title'] = $title ?: Str::title(str_replace('-', ' ', $slug));
            File::put($themeJsonPath, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        $theme = Theme::create([
            'name' => $slug,
            'title' => $title ?: Str::title(str_replace('-', ' ', $slug)),
            'version' => '1.0.0',
            'author' => null,
            'description' => null,
            'path' => $slug,
            'thumbnail' => 'screenshot.png',
            'type' => 'storefront',
        ]);

        return $theme;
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
