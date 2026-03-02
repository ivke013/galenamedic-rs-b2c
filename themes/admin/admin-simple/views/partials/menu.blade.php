@php
$menu = app(\App\Services\AdminMenuService::class);
$menuItems = $menu->getItems();
$isActive = function ($url) { $p = trim(parse_url($url, PHP_URL_PATH) ?: '', '/'); return $p && request()->is($p . '*'); };
$slug = function ($label) { return \Illuminate\Support\Str::slug($label); };
@endphp
<ul id="nav" role="menubar">
@forelse($menuItems as $i => $item)
    @if(!empty($item['children']))
    <li data-ui-id="menu-{{ $slug($item['label']) }}" class="item-{{ $slug($item['label']) }} parent level-0 {{ collect($item['children'])->contains(fn($c) => $isActive($c['url'] ?? '')) ? '_active' : '' }}" id="menu-{{ $slug($item['label']) }}-{{ $i }}" aria-haspopup="true" role="menu-item">
        <a href="#" class="admin-menu-trigger" data-submenu="m2-submenu-{{ $i }}" aria-expanded="false" title="{{ $item['label'] }}"><i class="bi {{ $item['icon'] ?? 'bi-circle' }}"></i><span class="menu-label">{{ $item['label'] }}</span>@if(collect($item['children'])->contains(fn($c) => ($c['url'] ?? '') === route('catalog.questions.index')) && ($pending_questions_count ?? 0) > 0)<span class="badge bg-danger rounded-pill ms-1">{{ min($pending_questions_count, 99) }}</span>@endif@if(collect($item['children'])->contains(fn($c) => ($c['url'] ?? '') === route('reviews.index')) && ($pending_reviews_count ?? 0) > 0)<span class="badge bg-danger rounded-pill ms-1">{{ min($pending_reviews_count, 99) }}</span>@endif</a>
        <div class="submenu" id="m2-submenu-{{ $i }}" aria-labelledby="menu-{{ $slug($item['label']) }}-{{ $i }}" role="dialog" aria-label="{{ $item['label'] }}">
            <strong class="submenu-title">{{ $item['label'] }}</strong>
            <a href="#" class="action-close _close" data-role="close-submenu" aria-label="{{ __('Close') }}"></a>
            <ul role="menu">
                @foreach($item['children'] as $child)
                <li class="level-1" role="menu-item">
                    <a href="{{ $child['url'] }}" class="{{ $isActive($child['url'] ?? '') ? '_active' : '' }}"><span>{{ $child['label'] }}</span>@if(($child['url'] ?? '') === route('catalog.questions.index') && ($pending_questions_count ?? 0) > 0)<span class="badge bg-danger rounded-pill ms-1">{{ min($pending_questions_count, 99) }}</span>@endif@if(($child['url'] ?? '') === route('reviews.index') && ($pending_reviews_count ?? 0) > 0)<span class="badge bg-danger rounded-pill ms-1">{{ min($pending_reviews_count, 99) }}</span>@endif</a>
                </li>
                @endforeach
            </ul>
        </div>
    </li>
    @else
    <li data-ui-id="menu-{{ $slug($item['label']) }}" class="item-{{ $slug($item['label']) }} level-0 {{ $isActive($item['url']) ? '_active' : '' }}" id="menu-{{ $slug($item['label']) }}-{{ $i }}" role="menu-item">
        <a href="{{ $item['url'] }}" class="{{ $isActive($item['url']) ? '_active' : '' }}" title="{{ $item['label'] }}"><i class="bi {{ $item['icon'] ?? 'bi-circle' }}"></i><span class="menu-label">{{ $item['label'] }}</span></a>
    </li>
    @endif
@empty
    <li class="item-dashboard level-0" role="menu-item">
        <a href="{{ route('dashboard') }}" title="{{ __('admin.dashboard') }}"><i class="bi bi-speedometer2"></i><span class="menu-label">{{ __('admin.dashboard') }}</span></a>
    </li>
    <li class="item-users parent level-0" role="menu-item">
        <a href="#" class="admin-menu-trigger" data-submenu="m2-submenu-users" title="{{ __('admin.users') }}"><i class="bi bi-people"></i><span class="menu-label">{{ __('admin.users') }}</span></a>
        <div class="submenu" id="m2-submenu-users">
            <strong class="submenu-title">{{ __('admin.users') }}</strong>
            <a href="#" class="action-close _close" data-role="close-submenu"></a>
            <ul role="menu">
                <li class="level-1" role="menu-item"><a href="{{ route('admin.users.index') }}"><span>{{ __('admin.users') }}</span></a></li>
            </ul>
        </div>
    </li>
    <li class="item-themes level-0" role="menu-item">
        <a href="{{ route('admin.themes.index') }}" title="{{ __('theme::theme.themes') }}"><i class="bi bi-palette"></i><span class="menu-label">{{ __('theme::theme.themes') }}</span></a>
    </li>
    <li class="item-settings level-0" role="menu-item">
        <a href="{{ route('admin.settings.index') }}" title="{{ __('settings::settings.page_title') }}"><i class="bi bi-gear"></i><span class="menu-label">{{ __('settings::settings.page_title') }}</span></a>
    </li>
@endforelse
@can('inventory.view')
    <li data-ui-id="menu-inventory" class="item-inventory parent level-0 {{ request()->is('admin/inventory*') ? '_active' : '' }}" aria-haspopup="true" role="menu-item">
        <a href="#" class="admin-menu-trigger" data-submenu="m2-submenu-inventory" aria-expanded="false" title="{{ __('inventory::inventory.inventory') }}"><i class="bi bi-box-seam"></i><span class="menu-label">{{ __('inventory::inventory.inventory') }}</span></a>
        <div class="submenu" id="m2-submenu-inventory" aria-labelledby="menu-inventory" role="dialog" aria-label="{{ __('inventory::inventory.inventory') }}">
            <strong class="submenu-title">{{ __('inventory::inventory.inventory') }}</strong>
            <a href="#" class="action-close _close" data-role="close-submenu" aria-label="{{ __('Close') }}"></a>
            <ul role="menu">
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.warehouses.index') }}" class="{{ request()->routeIs('inventory.admin.warehouses.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.warehouses') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.stock.index') }}" class="{{ request()->routeIs('inventory.admin.stock.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.stock') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.movements.index') }}" class="{{ request()->routeIs('inventory.admin.movements.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.movements') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.transfers.index') }}" class="{{ request()->routeIs('inventory.admin.transfers.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.transfers') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.reservations.index') }}" class="{{ request()->routeIs('inventory.admin.reservations.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.reservations') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.adjustments.index') }}" class="{{ request()->routeIs('inventory.admin.adjustments.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.adjustments') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.replenishments.index') }}" class="{{ request()->routeIs('inventory.admin.replenishments.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.replenishments') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.order-by-supplier.index') }}" class="{{ request()->routeIs('inventory.admin.order-by-supplier.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.order_by_supplier') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.reports.index') }}" class="{{ request()->routeIs('inventory.admin.reports.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.reports') }}</span></a></li>
                <li class="level-1" role="menu-item"><a href="{{ route('inventory.admin.settings.index') }}" class="{{ request()->routeIs('inventory.admin.settings.*') ? '_active' : '' }}"><span>{{ __('inventory::inventory.settings') }}</span></a></li>
            </ul>
        </div>
    </li>
@endcan
</ul>