@php
$menu = app(\App\Services\AdminMenuService::class);
$menuItems = $menu->getItems();
$isActive = function ($url) { $p = trim(parse_url($url, PHP_URL_PATH) ?: '', '/'); return $p && request()->is($p . '*'); };
@endphp
@forelse($menuItems as $i => $item)
    @if(!empty($item['children']))
        @php $childActive = collect($item['children'])->contains(fn($c) => $isActive($c['url'] ?? '')); @endphp
        <div class="mb-1">
            <a class="nav-link {{ $childActive ? 'active' : '' }}" href="#asm-{{ $i }}" data-bs-toggle="collapse" role="button" aria-expanded="{{ $childActive ? 'true' : 'false' }}">
                {{ $item['label'] }}
            </a>
            <div class="collapse {{ $childActive ? 'show' : '' }}" id="asm-{{ $i }}">
                @foreach($item['children'] as $child)
                <a class="nav-link py-2 ps-4 {{ $isActive($child['url'] ?? '') ? 'active' : '' }}" href="{{ $child['url'] }}">{{ $child['label'] }}</a>
                @endforeach
            </div>
        </div>
    @else
        <a class="nav-link {{ $isActive($item['url']) ? 'active' : '' }}" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
    @endif
@empty
    <a class="nav-link" href="{{ url('/dashboard') }}">{{ __('admin.dashboard') }}</a>
    <a class="nav-link" href="{{ url('/admin/users') }}">{{ __('admin.users') }}</a>
    <a class="nav-link" href="{{ url('/admin/themes') }}">{{ __('theme::theme.themes') }}</a>
    <a class="nav-link" href="{{ url('/admin/settings') }}">{{ __('settings::settings.page_title') }}</a>
@endforelse
