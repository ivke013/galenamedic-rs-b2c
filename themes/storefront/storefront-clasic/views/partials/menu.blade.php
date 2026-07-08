{{-- Header main menu: stavke iz admin main-menu (CMS), bez dropdowna – samo lista linkova --}}
@php
  $mainMenu = $mainMenu ?? null;
  $rootItems = $mainMenu?->items ?? collect();
@endphp
<nav class="main-menu">
  <ul class="storefront-nav hidden sm:flex items-center gap-1 flex-wrap list-none m-0 p-0">
    @foreach($rootItems as $item)
      @php
        $url = $item->resolveUrl() ?? '#';
        $label = $item->label ?? '';
        $isGroupTitle = ($item->type ?? '') === 'group_title';
        $dontLink = $item->dont_link ?? false;
        $openInNewTab = $item->open_in_new_tab ?? false;
      @endphp
      <li>
        @if($isGroupTitle || $dontLink)
          <span class="text-gray-700 px-3 py-2 rounded-md text-sm font-bold block">{{ $label }}</span>
        @else
          <a href="{{ $url }}"
             class="text-gray-700 hover:text-gray-900 px-3 py-2 rounded-md text-sm font-bold block"
             @if($openInNewTab) target="_blank" rel="noopener noreferrer" @endif
          >{{ $label }}</a>
        @endif
      </li>
    @endforeach
  </ul>
</nav>
