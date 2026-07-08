{{-- Mega menu with two panels: left = tab buttons (children), right = content (grandchildren) --}}
<nav class="main-menu main-menu--mega-tabs">
  <ul>
    @php
      $rootItems = $mainMenu?->items ?? collect();
      $topLevelItems = $rootItems;
    @endphp
    @foreach($topLevelItems as $item)
      @php
        $children = $item->children ?? collect();
        $hasChildren = $children->isNotEmpty();
        $url = $item->resolveUrl();
      @endphp
      @if($hasChildren)
        <li class="has-sub-item mega-tabs-item">
          <a href="{{ $url }}">{{ $item->label }}</a>
          <div class="mega-menu mega-menu--tabs">
            <div class="mega-menu__inner">
              <div class="mega-menu__tabs">
                @foreach($children as $idx => $child)
                  @php
                    $childUrl = method_exists($child, 'resolveUrl') ? $child->resolveUrl() : ($child->url ?? '#');
                    $childLabel = $child->label ?? '';
                  @endphp
                  <a href="{{ $childUrl }}" class="mega-menu__tab {{ $loop->first ? 'active' : '' }}" data-tab="{{ $loop->index }}">
                    <span>{{ $childLabel }}</span>
                    <span class="mega-menu__tab-arrow">›</span>
                  </a>
                @endforeach
              </div>
              <div class="mega-menu__panels">
                @foreach($children as $idx => $child)
                  @php
                    $childUrl = method_exists($child, 'resolveUrl') ? $child->resolveUrl() : ($child->url ?? '#');
                    $bannerImg = $child->background_image ?? $item->background_image ?? null;
                    $bannerDesc = $child->description ?? $item->description ?? '';
                    $bannerBtnText = $child->tip_label ?? $item->tip_label ?? (app()->getLocale() === 'sr' ? 'Saznaj više' : 'Learn more');
                  @endphp
                  <div class="mega-menu__panel {{ $loop->first ? 'active' : '' }}" data-panel="{{ $loop->index }}">
                    <div class="mega-menu__panel-content">
                      @php $grandchildren = $child->children ?? collect(); @endphp
                      @if($grandchildren->isEmpty())
                        <ul class="mega-menu__links">
                          <li><a href="{{ $childUrl }}">{{ $child->label ?? '' }}</a></li>
                        </ul>
                      @else
                        <div class="mega-menu__content">
                          @php $orphanLinks = collect(); @endphp
                          @foreach($grandchildren as $gc)
                            @php $isGroupTitle = ($gc->type ?? '') === 'group_title'; @endphp
                            @if($isGroupTitle)
                              @if($orphanLinks->isNotEmpty())
                                <div class="mega-menu__section">
                                  <ul class="mega-menu__links">
                                    @foreach($orphanLinks as $o)
                                      @php $oUrl = method_exists($o, 'resolveUrl') ? $o->resolveUrl() : ($o->url ?? '#'); $oLabel = $o->label ?? ''; @endphp
                                      <li><a href="{{ $oUrl }}">{{ $oLabel }}</a></li>
                                    @endforeach
                                  </ul>
                                </div>
                                @php $orphanLinks = collect(); @endphp
                              @endif
                              <div class="mega-menu__section">
                                <h6 class="mega-menu__group-title">{{ $gc->label ?? '' }}</h6>
                                <ul class="mega-menu__links">
                                  @foreach($gc->children ?? collect() as $gcc)
                                    @php $gccUrl = method_exists($gcc, 'resolveUrl') ? $gcc->resolveUrl() : ($gcc->url ?? '#'); $gccLabel = $gcc->label ?? ''; @endphp
                                    <li><a href="{{ $gccUrl }}">{{ $gccLabel }}</a></li>
                                  @endforeach
                                </ul>
                              </div>
                            @else
                              @php $orphanLinks = $orphanLinks->push($gc); @endphp
                            @endif
                          @endforeach
                          @if($orphanLinks->isNotEmpty())
                            <div class="mega-menu__section">
                              <ul class="mega-menu__links">
                                @foreach($orphanLinks as $o)
                                  @php $oUrl = method_exists($o, 'resolveUrl') ? $o->resolveUrl() : ($o->url ?? '#'); $oLabel = $o->label ?? ''; @endphp
                                  <li><a href="{{ $oUrl }}">{{ $oLabel }}</a></li>
                                @endforeach
                              </ul>
                            </div>
                          @endif
                        </div>
                      @endif
                    </div>
                    <div class="mega-menu__banner">
                      <div class="mega-menu__banner-img">
                        @if($bannerImg)
                          <a href="{{ $childUrl }}"><img src="{{ str_starts_with($bannerImg, 'http') ? $bannerImg : asset($bannerImg) }}" alt=""></a>
                        @else
                          <div class="mega-menu__banner-placeholder">Banner</div>
                        @endif
                      </div>
                      <div class="mega-menu__banner-body">
                        @if($bannerDesc)
                          <p class="mega-menu__banner-desc">{{ $bannerDesc }}</p>
                        @endif
                        <a href="{{ $childUrl }}" class="mega-menu__banner-btn">{{ $bannerBtnText }}</a>
                      </div>
                    </div>
                  </div>
                @endforeach
              </div>
            </div>
          </div>
        </li>
      @else
        <li>
          <a href="{{ $url }}">{{ $item->label }}</a>
        </li>
      @endif
    @endforeach
  </ul>
</nav>
