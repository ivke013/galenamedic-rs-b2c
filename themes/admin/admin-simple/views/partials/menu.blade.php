@php
$menu = app(\App\Services\AdminMenuService::class);
$menuItems = $menu->getItems();
$isActive = function ($url) { $p = trim(parse_url($url, PHP_URL_PATH) ?: '', '/'); return $p && request()->is($p . '*'); };
@endphp
@forelse($menuItems as $i => $item)
    @if(!empty($item['children']))
        <a href="#" class="m2-nav-item {{ collect($item['children'])->contains(fn($c) => $isActive($c['url'] ?? '')) ? 'active' : '' }}" data-bs-toggle="offcanvas" data-bs-target="#m2-submenu-{{ $i }}" role="button" title="{{ $item['label'] }}" aria-controls="m2-submenu-{{ $i }}">
            <i class="bi {{ $item['icon'] ?? 'bi-circle' }}"></i>
            <span>{{ $item['label'] }}</span>
        </a>
    @else
        <a href="{{ $item['url'] }}" class="m2-nav-item {{ $isActive($item['url']) ? 'active' : '' }}" title="{{ $item['label'] }}">
            <i class="bi {{ $item['icon'] ?? 'bi-circle' }}"></i>
            <span>{{ $item['label'] }}</span>
        </a>
    @endif
@empty
    <a href="{{ url('/dashboard') }}" class="m2-nav-item" title="{{ __('admin.dashboard') }}"><i class="bi bi-speedometer2"></i><span>{{ __('admin.dashboard') }}</span></a>
    <a href="{{ url('/admin/users') }}" class="m2-nav-item" title="{{ __('admin.users') }}"><i class="bi bi-people"></i><span>{{ __('admin.users') }}</span></a>
    <a href="{{ url('/admin/themes') }}" class="m2-nav-item" title="{{ __('theme::theme.themes') }}"><i class="bi bi-palette"></i><span>{{ __('theme::theme.themes') }}</span></a>
    <a href="{{ url('/admin/settings') }}" class="m2-nav-item" title="{{ __('settings::settings.page_title') }}"><i class="bi bi-gear"></i><span>{{ __('settings::settings.page_title') }}</span></a>
@endforelse
