{{-- Lista kategorija u dropdownu (kao na stranici kategorije u sidebaru) --}}
@php $items = $items ?? $menuCategories ?? collect(); @endphp
<div class="categories-dropdown-list max-h-[70vh] overflow-y-auto w-full max-w-md">
    <ul class="space-y-0">
        @foreach($items as $category)
            @php
                $children = $category['children'] ?? [];
                $hasChildren = count($children) > 0;
            @endphp
            <li class="categories-dropdown-list__item {{ $hasChildren ? 'has-children' : '' }}">
                <a href="{{ $category['url'] ?? '#' }}" class="block px-4 py-2.5 text-sm text-gray-700 hover:bg-gray-100 hover:text-gray-900 rounded-lg">
                    {{ $category['name'] ?? '' }}
                </a>
                @if($hasChildren)
                    <ul class="categories-dropdown-list__subnav ml-4 mt-0 space-y-0 border-l border-gray-200 pl-2">
                        @foreach($children as $child)
                            @php
                                $subChildren = $child['children'] ?? [];
                                $childHasChildren = count($subChildren) > 0;
                            @endphp
                            <li class="{{ $childHasChildren ? 'has-children' : '' }}">
                                <a href="{{ $child['url'] ?? '#' }}" class="block px-3 py-2 text-sm text-gray-600 hover:bg-gray-100 hover:text-gray-900 rounded-lg">
                                    {{ $child['name'] ?? '' }}
                                </a>
                                @if($childHasChildren)
                                    <ul class="ml-4 space-y-0 border-l border-gray-100 pl-2">
                                        @foreach($subChildren as $grandchild)
                                            <li>
                                                <a href="{{ $grandchild['url'] ?? '#' }}" class="block px-3 py-1.5 text-sm text-gray-500 hover:bg-gray-100 hover:text-gray-800 rounded">
                                                    {{ $grandchild['name'] ?? '' }}
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
</div>
