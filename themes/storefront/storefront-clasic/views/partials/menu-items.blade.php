{{-- Recursive partial for nested category menu items --}}
@foreach($items ?? [] as $item)
    @if(count($item['children'] ?? []) > 0)
        <div class="relative menu-item-has-children group/item">
            <a href="{{ $item['url'] }}" class="flex items-center justify-between px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 font-medium">{{ $item['name'] }}<svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg></a>
            <div class="absolute left-full top-0 ml-0 min-w-[12rem] rounded-md bg-white shadow-lg ring-1 ring-black ring-opacity-5 opacity-0 invisible group-hover/item:opacity-100 group-hover/item:visible transition-all duration-150 z-50 py-1">
                @include('partials.menu-items', ['items' => $item['children']])
            </div>
        </div>
    @else
        <a href="{{ $item['url'] }}" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">{{ $item['name'] }}</a>
    @endif
@endforeach
