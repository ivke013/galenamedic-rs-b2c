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
        if ($theme->isStorefront()) {
            if ($theme->isDefaultStorefront()) {
                throw new \InvalidArgumentException(__('theme::theme.cannot_delete_default'));
            }
            $activeStores = Store::where('storefront_theme', $theme->name)->count();
            if ($activeStores > 0) {
                throw new \InvalidArgumentException(__('theme::theme.cannot_delete_active'));
            }
        } else {
            $activeAdmin = $this->getAdminTheme();
            if ($activeAdmin === $theme->name) {
                throw new \InvalidArgumentException(__('theme::theme.cannot_delete_active_admin'));
            }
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
    private const STOREFRONT_PREFIX = 'storefront-';
    private const ADMIN_PREFIX = 'admin-';
    private const ADMIN_DIR = 'admin';
    private const STOREFRONT_DIR = 'storefront';

    protected function themePath(string $slug, string $type): string
    {
        $dir = $type === 'admin' ? self::ADMIN_DIR : self::STOREFRONT_DIR;
        return $dir . '/' . $slug;
    }

    protected function ensureStorefrontPrefix(string $slug): string
    {
        return str_starts_with($slug, self::STOREFRONT_PREFIX) ? $slug : self::STOREFRONT_PREFIX . $slug;
    }

    protected function ensureAdminPrefix(string $slug): string
    {
        return str_starts_with($slug, self::ADMIN_PREFIX) ? $slug : self::ADMIN_PREFIX . $slug;
    }

    public function createBlankTheme(string $slug, string $title): Theme
    {
        $slug = Str::slug($slug);
        if (empty($slug)) {
            throw new \InvalidArgumentException(__('theme::theme.invalid_slug'));
        }
        $slug = $this->ensureStorefrontPrefix($slug);
        if ($slug === self::SKELETON_SLUG) {
            throw new \InvalidArgumentException(__('theme::theme.skeleton_reserved'));
        }

        $path = $this->themePath($slug, 'storefront');
        $themePath = base_path('themes') . '/' . $path;
        if (is_dir($themePath) || Theme::where('name', $slug)->exists()) {
            throw new \InvalidArgumentException(__('theme::theme.theme_exists', ['slug' => $slug]));
        }

        File::ensureDirectoryExists($themePath);
        File::ensureDirectoryExists($themePath . '/assets/css');
        File::ensureDirectoryExists($themePath . '/assets/js');
        File::ensureDirectoryExists($themePath . '/views/layouts');
        File::ensureDirectoryExists($themePath . '/views/partials');

        $titleVal = $title ?: Str::title(str_replace('-', ' ', $slug));
        $meta = [
            'name' => $slug,
            'title' => $titleVal,
            'version' => '1.0.0',
            'author' => '',
            'description' => '',
        ];
        File::put($themePath . '/theme.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        File::put($themePath . '/assets/css/app.css', "/* Theme styles */\nbody { margin: 0; font-family: sans-serif; }\n");
        File::put($themePath . '/assets/js/functions.js', "document.addEventListener('DOMContentLoaded', function() { /* Theme JS */ });\n");

        $layoutBlade = <<<'BLADE'
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    @css('app.css')
    @if(!empty($storefrontCustomCss ?? ''))<style>{!! $storefrontCustomCss !!}</style>@endif
    @stack('styles')
</head>
<body>
    @include('theme::partials.header')
    <main>@yield('content')</main>
    @include('theme::partials.footer')
    @js('functions.js')
    @if(!empty($storefrontCustomJs ?? ''))<script>{!! $storefrontCustomJs !!}</script>@endif
    @stack('scripts')
</body>
</html>
BLADE;
        File::put($themePath . '/views/layouts/app.blade.php', $layoutBlade);

        File::put($themePath . '/views/home.blade.php', "@extends('theme::layouts.app')\n@section('content')\n<div><h1>Welcome</h1><p>{{ config('app.name') }}</p></div>\n@endsection\n");
        File::put($themePath . '/views/partials/header.blade.php', "<header><nav><a href=\"/\">Home</a></nav></header>");
        File::put($themePath . '/views/partials/footer.blade.php', "<footer><p>&copy; {{ date('Y') }}</p></footer>");

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        File::put($themePath . '/screenshot.png', $png);

        return Theme::create([
            'name' => $slug,
            'title' => $titleVal,
            'version' => '1.0.0',
            'author' => null,
            'description' => null,
            'path' => $path,
            'thumbnail' => 'screenshot.png',
            'type' => 'storefront',
        ]);
    }

    public function createFromSkeleton(string $slug, string $title): Theme
    {
        $slug = Str::slug($slug);
        if (empty($slug)) {
            throw new \InvalidArgumentException(__('theme::theme.invalid_slug'));
        }
        $slug = $this->ensureStorefrontPrefix($slug);
        if ($slug === self::SKELETON_SLUG) {
            throw new \InvalidArgumentException(__('theme::theme.skeleton_reserved'));
        }

        $skeletonPath = base_path('themes') . '/' . self::STOREFRONT_DIR . '/' . self::SKELETON_SLUG;
        $path = $this->themePath($slug, 'storefront');
        $targetPath = base_path('themes') . '/' . $path;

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
            'path' => $path,
            'thumbnail' => 'screenshot.png',
            'type' => 'storefront',
        ]);

        return $theme;
    }

    public function activateAdminTheme(Theme $theme): void
    {
        if (!$theme->isAdmin()) {
            throw new \InvalidArgumentException(__('theme::theme.admin_theme_activate_via_settings'));
        }
        $this->setAdminTheme($theme->name);
    }

    public function duplicateTheme(Theme $source, string $newSlug, string $newTitle): Theme
    {
        $newSlug = Str::slug($newSlug);
        if (empty($newSlug)) {
            throw new \InvalidArgumentException(__('theme::theme.invalid_slug'));
        }
        $newSlug = $source->isAdmin() ? $this->ensureAdminPrefix($newSlug) : $this->ensureStorefrontPrefix($newSlug);

        if (in_array($newSlug, [self::SKELETON_SLUG, self::ADMIN_SKELETON_SLUG, Theme::DEFAULT_ADMIN_SLUG], true)) {
            throw new \InvalidArgumentException(__('theme::theme.skeleton_reserved'));
        }

        $path = $this->themePath($newSlug, $source->type);
        $sourcePath = base_path('themes') . '/' . $source->path;
        $targetPath = base_path('themes') . '/' . $path;

        if (!is_dir($sourcePath)) {
            throw new \RuntimeException(__('theme::theme.theme_folder_not_found'));
        }
        if (is_dir($targetPath) || Theme::where('name', $newSlug)->exists()) {
            throw new \InvalidArgumentException(__('theme::theme.theme_exists', ['slug' => $newSlug]));
        }

        File::copyDirectory($sourcePath, $targetPath);

        $themeJsonPath = $targetPath . '/theme.json';
        if (File::exists($themeJsonPath)) {
            $meta = json_decode(File::get($themeJsonPath), true) ?? [];
            $meta['name'] = $newSlug;
            $meta['title'] = $newTitle ?: Str::title(str_replace('-', ' ', $newSlug));
            File::put($themeJsonPath, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        return Theme::create([
            'name' => $newSlug,
            'title' => $newTitle ?: Str::title(str_replace('-', ' ', $newSlug)),
            'version' => $source->version ?? '1.0.0',
            'author' => $source->author,
            'description' => $source->description,
            'path' => $path,
            'thumbnail' => $source->thumbnail ?? 'screenshot.png',
            'type' => $source->type,
        ]);
    }

    public const ADMIN_SKELETON_SLUG = 'admin-skeleton';

    public function createFromAdminSkeleton(string $slug, string $title): Theme
    {
        $slug = Str::slug($slug);
        if (empty($slug)) {
            throw new \InvalidArgumentException(__('theme::theme.invalid_slug'));
        }
        $slug = $this->ensureAdminPrefix($slug);
        if ($slug === self::ADMIN_SKELETON_SLUG) {
            throw new \InvalidArgumentException(__('theme::theme.skeleton_reserved'));
        }

        $path = $this->themePath($slug, 'admin');
        $skeletonPath = base_path('themes') . '/' . self::ADMIN_DIR . '/' . self::ADMIN_SKELETON_SLUG;
        $targetPath = base_path('themes') . '/' . $path;

        if (!is_dir($skeletonPath)) {
            throw new \RuntimeException(__('theme::theme.admin_skeleton_not_found'));
        }
        if (is_dir($targetPath) || Theme::where('name', $slug)->exists()) {
            throw new \InvalidArgumentException(__('theme::theme.theme_exists', ['slug' => $slug]));
        }

        File::copyDirectory($skeletonPath, $targetPath);

        $themeJsonPath = $targetPath . '/theme.json';
        if (File::exists($themeJsonPath)) {
            $meta = json_decode(File::get($themeJsonPath), true) ?? [];
            $meta['name'] = $slug;
            $meta['title'] = $title ?: Str::title(str_replace('-', ' ', $slug));
            File::put($themeJsonPath, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }

        return Theme::create([
            'name' => $slug,
            'title' => $title ?: Str::title(str_replace('-', ' ', $slug)),
            'version' => '1.0.0',
            'author' => null,
            'description' => null,
            'path' => $path,
            'thumbnail' => 'screenshot.png',
            'type' => 'admin',
        ]);
    }

    public function createBlankAdminTheme(string $slug, string $title): Theme
    {
        $slug = Str::slug($slug);
        if (empty($slug)) {
            throw new \InvalidArgumentException(__('theme::theme.invalid_slug'));
        }
        $slug = $this->ensureAdminPrefix($slug);
        if ($slug === self::ADMIN_SKELETON_SLUG) {
            throw new \InvalidArgumentException(__('theme::theme.skeleton_reserved'));
        }

        $path = $this->themePath($slug, 'admin');
        $themePath = base_path('themes') . '/' . $path;
        if (is_dir($themePath) || Theme::where('name', $slug)->exists()) {
            throw new \InvalidArgumentException(__('theme::theme.theme_exists', ['slug' => $slug]));
        }

        File::ensureDirectoryExists($themePath);
        File::ensureDirectoryExists($themePath . '/assets/css');
        File::ensureDirectoryExists($themePath . '/assets/js');
        File::ensureDirectoryExists($themePath . '/views/layouts');
        File::ensureDirectoryExists($themePath . '/views/partials');

        $titleVal = $title ?: Str::title(str_replace('-', ' ', $slug));
        $meta = ['name' => $slug, 'title' => $titleVal, 'version' => '1.0.0', 'author' => '', 'description' => ''];
        File::put($themePath . '/theme.json', json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $css = <<<'CSS'
/* Admin theme – classic Bootstrap layout */
body { margin: 0; font-family: system-ui, sans-serif; }
.sidebar { width: 250px; min-height: 100vh; background: #212529; color: #dee2e6; flex-shrink: 0; }
.sidebar .nav-link { color: #dee2e6; padding: 0.5rem 1rem; border-radius: 0.25rem; margin: 0 0.5rem; }
.sidebar .nav-link:hover { color: #fff; background: rgba(255,255,255,0.1); }
.sidebar .nav-link.active { color: #fff; background: #0d6efd; }
.sidebar .nav-link.active:hover { color: #fff; }
.main-content { flex: 1; margin-left: 250px; padding: 0; background: #f8f9fa; min-height: 100vh; display: flex; flex-direction: column; }
.navbar-brand { font-weight: 600; }
@media (max-width: 768px) {
    .sidebar { width: 100%; position: relative; }
    .main-content { margin-left: 0; }
}
CSS;
        File::put($themePath . '/assets/css/app.css', $css);
        File::put($themePath . '/assets/js/functions.js', "document.addEventListener('DOMContentLoaded', function() {});\n");

        $layoutBlade = <<<'BLADE'
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@include('partials.head')
<body>
<div class="d-flex">
    @include('partials.aside')
    <div class="main-content flex-grow-1 d-flex flex-column">
        @include('partials.header')
        @if(session()->has('impersonate:original_user_id'))
        <div class="alert alert-warning mb-0 rounded-0" role="alert">
            {{ __('usermanager::usermanager.impersonating', ['name' => auth()->user()?->name ?? '']) }}
            <form action="{{ route('admin.users.leave-impersonation') }}" method="POST" class="d-inline ms-2">
                @csrf
                <button type="submit" class="btn btn-sm btn-warning">{{ __('usermanager::usermanager.impersonate_leave') }}</button>
            </form>
        </div>
        @endif
        <div class="container-fluid py-4">
            @yield('content')
        </div>
        @include('partials.footer')
    </div>
</div>
@include('partials.scripts')
@stack('scripts')
</body>
</html>
BLADE;
        File::put($themePath . '/views/layouts/app.blade.php', $layoutBlade);

        $headBlade = <<<'BLADE'
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('page-title', config('app.name')) - Admin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
@css('app.css')
@stack('styles')
</head>
BLADE;
        File::put($themePath . '/views/partials/head.blade.php', $headBlade);

        $asideBlade = <<<'BLADE'
<aside class="sidebar position-fixed top-0 start-0">
    <div class="p-3 border-bottom border-secondary">
        <a href="{{ route('dashboard') }}" class="text-white text-decoration-none fw-bold">{{ config('app.name') }}</a>
    </div>
    @auth
    <div class="p-3 small border-bottom border-secondary">
        <div class="text-white">{{ Auth::user()->name ?? 'User' }}</div>
        <div class="text-secondary">{{ Auth::user()->email ?? '' }}</div>
    </div>
    @endauth
    <nav class="nav flex-column py-2">
        @include('partials.menu')
    </nav>
</aside>
BLADE;
        File::put($themePath . '/views/partials/aside.blade.php', $asideBlade);

        $menuBlade = <<<'BLADE'
<a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">{{ __('admin.dashboard') }}</a>
@canany(['users.view', 'roles.view', 'permissions.view'])
<a class="nav-link {{ request()->is('admin/users*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">{{ __('admin.users') }}</a>
@can('roles.view')
<a class="nav-link {{ request()->is('admin/roles*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">{{ __('admin.roles') }}</a>
@endcan
@can('permissions.view')
<a class="nav-link {{ request()->is('admin/permissions*') ? 'active' : '' }}" href="{{ route('admin.permissions.index') }}">{{ __('admin.permissions') }}</a>
@endcan
@endcanany
@can('stores.view')
<a class="nav-link {{ request()->is('admin/stores*') ? 'active' : '' }}" href="{{ route('admin.stores.index') }}">{{ __('store::store.stores') }}</a>
@endcan
@can('themes.manage')
<a class="nav-link {{ request()->routeIs('admin.themes.index') ? 'active' : '' }}" href="{{ route('admin.themes.index') }}">{{ __('theme::theme.themes') }}</a>
@endcan
@canany(['settings.localization.*', 'settings.notifications.*', 'settings.payments.*', 'settings.seo.*', 'settings.shipping.*', 'settings.redirects.*'])
<a class="nav-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">{{ __('settings::settings.page_title') }}</a>
@endcanany
BLADE;
        File::put($themePath . '/views/partials/menu.blade.php', $menuBlade);

        $headerBlade = <<<'BLADE'
<header class="navbar navbar-expand navbar-light bg-white border-bottom px-4">
    <div class="container-fluid">
        @hasSection('toolbar')
        <div class="navbar-nav me-auto">
            @yield('toolbar')
        </div>
        @else
        <h1 class="navbar-brand mb-0">@yield('page-title', __('admin.dashboard'))</h1>
        @endif
        <div class="navbar-nav ms-auto">
            <a class="nav-link" href="{{ url('/') }}" target="_blank">{{ __('admin.view_site', [], 'View site') }}</a>
            <form action="{{ route('logout') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-link nav-link">{{ __('admin.logout', [], 'Logout') }}</button>
            </form>
        </div>
    </div>
</header>
BLADE;
        File::put($themePath . '/views/partials/header.blade.php', $headerBlade);

        $toolbarBlade = <<<'BLADE'
{{-- Toolbar: expects $title and $breadcrumbs (array of ['label' => '...', 'url' => '...'|null]) --}}
<h1 class="mb-1">{{ $title ?? '' }}</h1>
@if(!empty($breadcrumbs ?? []))
<nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
        @foreach($breadcrumbs as $item)
        <li class="breadcrumb-item {{ ($item['url'] ?? null) ? '' : 'active' }}">
            @if($item['url'] ?? null)
            <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
            @else
            {{ $item['label'] }}
            @endif
        </li>
        @endforeach
    </ol>
</nav>
@endif
BLADE;
        File::put($themePath . '/views/partials/toolbar.blade.php', $toolbarBlade);

        $footerBlade = <<<'BLADE'
<footer class="py-3 mt-auto border-top bg-white small text-muted">
    <div class="container-fluid">
        &copy; {{ date('Y') }} {{ config('app.name') }}
    </div>
</footer>
BLADE;
        File::put($themePath . '/views/partials/footer.blade.php', $footerBlade);

        $scriptsBlade = <<<'BLADE'
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
@js('functions.js')
BLADE;
        File::put($themePath . '/views/partials/scripts.blade.php', $scriptsBlade);

        $dashboardBlade = <<<'BLADE'
@extends('layouts.app')

@section('page-title', __('admin.dashboard'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('admin.dashboard'),
    'breadcrumbs' => [['label' => __('admin.dashboard'), 'url' => null]],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <h2>{{ __('admin.dashboard') }}</h2>
        <p class="text-muted">{{ __('admin.welcome', [], 'Welcome to the admin panel.') }}</p>
    </div>
</div>
@endsection
BLADE;
        File::put($themePath . '/views/dashboard.blade.php', $dashboardBlade);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        File::put($themePath . '/screenshot.png', $png);

        return Theme::create([
            'name' => $slug,
            'title' => $titleVal,
            'version' => '1.0.0',
            'author' => null,
            'description' => null,
            'path' => $path,
            'thumbnail' => 'screenshot.png',
            'type' => 'admin',
        ]);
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
        $now = now();
        DB::table('settings')->updateOrInsert(
            ['group' => 'admin_appearance', 'name' => 'admin_theme'],
            ['payload' => json_encode($themeSlug), 'updated_at' => $now, 'locked' => false, 'created_at' => $now]
        );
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
