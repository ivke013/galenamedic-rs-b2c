@php
$menu = app(\App\Services\AdminMenuService::class);
$menuItems = $menu->getItems();
$isActive = function ($url) { $p = trim(parse_url($url, PHP_URL_PATH) ?: '', '/'); return $p && request()->is($p . '*'); };
@endphp
@foreach($menuItems as $i => $item)
@if(!empty($item['children']))
<div class="offcanvas offcanvas-start m2-offcanvas" id="m2-submenu-{{ $i }}" tabindex="-1" aria-labelledby="m2-submenu-{{ $i }}-label">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title" id="m2-submenu-{{ $i }}-label">{{ $item['label'] }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Zatvori"></button>
    </div>
    <div class="offcanvas-body">
        @foreach($item['children'] as $child)
        <a href="{{ $child['url'] }}" class="{{ $isActive($child['url'] ?? '') ? 'active' : '' }}">{{ $child['label'] }}</a>
        @endforeach
    </div>
</div>
@endif
@endforeach
