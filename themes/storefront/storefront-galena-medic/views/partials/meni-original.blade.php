{{-- Main menu: ista struktura kao u static index.html (nav.main-menu > ul > li > a [+ ul > li...]) --}}
@php $rootItems = $mainMenu?->items ?? collect(); @endphp
<nav class="main-menu">
  <ul>
    @foreach($rootItems as $item)
      @include('partials._meni-item', ['item' => $item, 'level' => 0])
    @endforeach
  </ul>
</nav>
