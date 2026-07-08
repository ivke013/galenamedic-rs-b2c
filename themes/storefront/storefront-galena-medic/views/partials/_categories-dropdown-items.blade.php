@php
  $catIcon = '<span class="w-8 h-8 bg-primary-lighter inline-flex items-center justify-center rounded-full"><svg width="22" height="22" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.33333 4.58334C4.80203 4.58334 2.75 7.34609 2.75 10.1088C2.75 13.332 3.20833 15.6343 5.04167 18.3971C6.43541 20.264 8.29608 20.7321 10.2795 19.4245C10.7027 19.1454 11.2973 19.1454 11.7205 19.4245C13.7039 20.7321 15.5646 20.264 16.9583 18.3971C18.7917 15.6343 19.25 13.332 19.25 10.1088C19.25 7.34609 17.198 4.58334 14.6667 4.58334Z" fill="#5ED9BA"/><path d="M7.33333 4.58334C4.80203 4.58334 2.75 7.34609 2.75 10.1088C2.75 13.332 3.20833 15.6343 5.04167 18.3971C6.43541 20.264 8.29608 20.7321 10.2795 19.4245C10.7027 19.1454 11.2973 19.1454 11.7205 19.4245C13.7039 20.7321 15.5646 20.264 16.9583 18.3971C18.7917 15.6343 19.25 13.332 19.25 10.1088C19.25 7.34609 17.198 4.58334 14.6667 4.58334Z" stroke="#161C24" stroke-width="1.5" stroke-linejoin="round"/></svg></span>';
  $rootItems = $mainMenu?->items ?? collect();
@endphp
@foreach($rootItems as $item)
  @php
    $children = $item->children ?? collect();
    $hasChildren = $children->isNotEmpty();
    $url = $item->resolveUrl() ?? '#';
    $label = $item->label ?? '';
  @endphp
  <li class="py-[9px] group {{ $hasChildren ? 'relative' : '' }}">
    <a href="{{ $url }}" class="flex items-center gap-x-2 relative text-light-primary-text group-hover:text-primary">
      {!! $catIcon !!}
      {{ $label }}
      @if($hasChildren)
      <span class="absolute right-0 top-1/2 -translate-y-1/2">
        <i class="hgi hgi-stroke hgi-arrow-right-01 text-lg text-light-primary-text"></i>
      </span>
      @endif
    </a>
    @if($hasChildren)
    <ul class="absolute left-full top-0 z-60 w-[250px] max-w-[250px] bg-white rounded-2xl divide-y divide-gray-300 shadow-dark-z-24 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform translate-x-4 group-hover:translate-x-0">
      @foreach($children as $child)
        @php
          $grandchildren = $child->children ?? collect();
          $childHasChildren = $grandchildren->isNotEmpty();
          $childUrl = method_exists($child, 'resolveUrl') ? $child->resolveUrl() : ($child->url ?? '#');
          $childLabel = $child->label ?? '';
        @endphp
        @if($childHasChildren)
          <li class="py-[9px] px-4 group/item">
            <a href="{{ $childUrl }}" class="flex items-center gap-x-2 relative text-light-primary-text group-hover/item:text-primary">
              {{ $childLabel }}
              <span class="absolute right-0 top-1/2 -translate-y-1/2"><i class="hgi hgi-stroke hgi-arrow-right-01 text-lg text-light-primary-text"></i></span>
            </a>
            <ul class="absolute left-full top-0 z-60 w-[250px] max-w-[250px] bg-white rounded-2xl divide-y divide-gray-300 shadow-dark-z-24 opacity-0 invisible group-hover/item:opacity-100 group-hover/item:visible transition-all duration-300 transform translate-x-4 group-hover/item:translate-x-0">
              @foreach($grandchildren as $gc)
                @php
                  $gcUrl = method_exists($gc, 'resolveUrl') ? $gc->resolveUrl() : ($gc->url ?? '#');
                  $gcLabel = $gc->label ?? '';
                @endphp
                <li class="py-[9px] px-4 group/sub">
                  <a href="{{ $gcUrl }}" class="flex items-center gap-x-2 relative text-light-primary-text group-hover/sub:text-primary">{{ $gcLabel }}</a>
                </li>
              @endforeach
            </ul>
          </li>
        @else
          <li class="py-[9px] px-4 group/item">
            <a href="{{ $childUrl }}" class="flex items-center gap-x-2 relative text-light-primary-text group-hover/item:text-primary">{{ $childLabel }}</a>
          </li>
        @endif
      @endforeach
    </ul>
    @endif
  </li>
@endforeach
