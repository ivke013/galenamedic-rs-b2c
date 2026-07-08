{{-- Jedna stavka menija (rekurzivno): struktura kao u static index.html --}}
@php
  $level = (int) ($level ?? 0);
  $inMega = (bool) ($inMega ?? false);
  $url = $item->resolveUrl() ?? '#';
  $label = $item->label ?? '';
  $children = $item->children ?? collect();
  $hasChildren = $children->isNotEmpty();
  $isTopLevelWithChildren = $level === 0 && $hasChildren;
  $isInMegaTree = $inMega || $isTopLevelWithChildren;
  $allowNestedChildren = !($isInMegaTree && $level >= 2);
  $shouldRenderChildren = $hasChildren && $allowNestedChildren;
  $isGroupTitle = ($item->type ?? '') === 'group_title';
  $dontLink = $item->dont_link ?? false;
  $openInNewTab = $item->open_in_new_tab ?? false;
  $path = $url === '#' ? '' : ltrim(parse_url($url, PHP_URL_PATH) ?? $url, '/');
  $isActive = $path !== '' && request()->is($path, $path . '/*');
  $megaCols = $isTopLevelWithChildren
    ? min(6, max(1, (int) ($item->popup_columns ?? 3)))
    : null;
@endphp
<li class="{{ $isTopLevelWithChildren ? 'has-mega-dropdown' : '' }}"@if($megaCols !== null) style="--mega-cols: {{ $megaCols }}"@endif>
  @if($isGroupTitle || $dontLink)
    <a href="#">{{ $label }}</a>
  @else
    <a href="{{ $url }}"
       class="{{ $isActive ? 'active' : '' }}"
       @if($openInNewTab) target="_blank" rel="noopener noreferrer" @endif
    >{{ $label }}</a>
  @endif
  @if($shouldRenderChildren)
    <ul class="{{ $isTopLevelWithChildren ? 'sub_menu_nav down_menu' : '' }}">
      @foreach($children as $child)
        @include('partials._meni-item', ['item' => $child, 'level' => $level + 1, 'inMega' => $isInMegaTree])
      @endforeach
    </ul>
  @endif
</li>
