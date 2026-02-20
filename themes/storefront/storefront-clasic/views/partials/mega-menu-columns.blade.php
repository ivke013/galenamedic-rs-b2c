{{-- Mega menu: struktura kao u menu.html reference --}}
@php $children = $children ?? []; @endphp
<div class="category-nav nav__subnav">
    <ul>
        @foreach($children as $child)
            <li class="category-nav__item">
                <a href="{{ $child['url'] ?? '#' }}">
                    <span class="category-nav__name">{{ $child['name'] ?? '' }}</span>
                </a>
                <div class="category-nav__subnav">
                    <ul>
                        @foreach($child['children'] ?? [] as $grandchild)
                            <li>
                                <a href="{{ $grandchild['url'] ?? '#' }}">{{ $grandchild['name'] ?? '' }}</a>
                            </li>
                            @foreach($grandchild['children'] ?? [] as $great)
                                <li>
                                    <a href="{{ $great['url'] ?? '#' }}">{{ $great['name'] ?? '' }}</a>
                                </li>
                            @endforeach
                        @endforeach
                    </ul>
                </div>
            </li>
        @endforeach
    </ul>
</div>
