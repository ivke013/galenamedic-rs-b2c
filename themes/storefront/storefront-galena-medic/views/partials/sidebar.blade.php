<!-- sidebar -->
<div class="fixed top-0 left-0 w-[350px] bg-white h-full z-91 px-4 py-6 flex flex-col justify-between gap-y-6 overflow-y-auto shadow-dark-z-24 transition-all duration-250 ease-[cubic-bezier(0.645,0.045,0.355,1)] data-[state=open]:translate-x-0 data-[state=open]:opacity-100 data-[state=open]:visible data-[state=close]:-translate-x-[200px] data-[state=close]:opacity-0 data-[state=close]:invisible" id="sidebar" data-state="close">
      <div>
        <div class="relative pb-6">
          <img src="{{ current_theme_asset_url('assets/images/logo.svg') }}" alt="Logo" class="w-[100px]" loading="lazy">
          <button class="size-7 inline-flex items-center justify-center absolute top-0 right-0 rounded-full bg-[rgba(145,158,171,0.08)]" id="side-bar-menu-close">
            <i class="hgi hgi-stroke hgi-multiplication-sign text-xl leading-5"></i>
          </button>
        </div>

        <div class="flex flex-col gap-y-6">
          <nav class="mobile-menu">
            <ul>
              @php $rootItems = $mainMenu?->items ?? collect(); @endphp
              @foreach($rootItems as $item)
                @php
                  $children = $item->children ?? collect();
                  $hasChildren = $children->isNotEmpty();
                  $url = $item->resolveUrl();
                  $label = $item->label ?? '';
                  $isHome = request()->is('/') && $loop->first;
                @endphp
                @if($hasChildren)
                  <li class="has-sub-item"><span class="submenu-button"></span>
                    <a href="{{ $url }}" class="{{ $isHome ? 'active' : '' }}">{{ $label }}</a>
                    <ul>
                      @foreach($children as $child)
                        @php
                          $grandchildren = $child->children ?? collect();
                          $childHasChildren = $grandchildren->isNotEmpty();
                          $childUrl = method_exists($child, 'resolveUrl') ? $child->resolveUrl() : ($child->url ?? '#');
                          $childLabel = $child->label ?? '';
                        @endphp
                        @if($childHasChildren)
                          <li class="has-sub-item"><span class="submenu-button"></span>
                            <a href="{{ $childUrl }}">{{ $childLabel }}</a>
                            <ul>
                              @foreach($grandchildren as $gc)
                                @php
                                  $gcUrl = method_exists($gc, 'resolveUrl') ? $gc->resolveUrl() : ($gc->url ?? '#');
                                  $gcLabel = $gc->label ?? '';
                                  $gcChildren = $gc->children ?? collect();
                                @endphp
                                @if($gcChildren->isNotEmpty())
                                  <li class="has-sub-item"><span class="submenu-button"></span>
                                    <a href="{{ $gcUrl }}">{{ $gcLabel }}</a>
                                    <ul>
                                      @foreach($gcChildren as $gcc)
                                        @php
                                          $gccUrl = method_exists($gcc, 'resolveUrl') ? $gcc->resolveUrl() : ($gcc->url ?? '#');
                                          $gccLabel = $gcc->label ?? '';
                                        @endphp
                                        <li><a href="{{ $gccUrl }}">{{ $gccLabel }}</a></li>
                                      @endforeach
                                    </ul>
                                  </li>
                                @else
                                  <li><a href="{{ $gcUrl }}">{{ $gcLabel }}</a></li>
                                @endif
                              @endforeach
                            </ul>
                          </li>
                        @else
                          <li><a href="{{ $childUrl }}">{{ $childLabel }}</a></li>
                        @endif
                      @endforeach
                    </ul>
                  </li>
                @else
                  <li>
                    <a href="{{ $url }}" class="{{ $isHome ? 'active' : '' }}">{{ $label }}</a>
                  </li>
                @endif
              @endforeach
            </ul>
          </nav>
          <div class="border border-gray-500/24 p-5 rounded-2xl">
            <div class="flex flex-col gap-y-3">
              <a href="{{ route('login') }}" class="flex items-center gap-x-2 login-page-btn">
                <span class="inline-flex items-center justify-center bg-warning size-8 rounded-full"><i class="hgi hgi-stroke hgi-lock-sync-01 text-base text-light-primary-text"></i>
                </span>
                {{ __('storefront::storefront.log_in') }} / {{ __('storefront::storefront.sign_up') }}
              </a>
              @php
                $sidebarPhone = ($contactSettings ?? null)?->phone_fixed ?: (($contactSettings ?? null)?->phone_mobile ?? '');
              @endphp
              @if($sidebarPhone)
              <a href="tel:{{ preg_replace('/\s+/', '', $sidebarPhone) }}" class="flex items-center gap-x-2">
                <span class="inline-flex items-center justify-center bg-warning size-8 rounded-full">
                  <i class="hgi hgi-stroke hgi-call text-base text-light-primary-text"></i>
                </span>
                {{ $sidebarPhone }}
              </a>
              @endif
            </div>
          </div>
          <div>
            <div class="mb-3 text-base font-semibold" role="presentation">Follow us</div>
            <ul class="flex items-center gap-x-4">
              <li>
                <a href="#" class="inline-flex items-center justify-center gap-x-2"><span class="size-8 bg-primary-dark inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-facebook-01 text-base text-white"></i></span></a>
              </li>
              <li>
                <a href="#" class="inline-flex items-center justify-center gap-x-2">
                  <span class="size-8 bg-primary-dark inline-flex items-center justify-center rounded-full">
                    <i class="hgi hgi-stroke hgi-linkedin-01 text-base text-white"></i> </span></a>
              </li>
              <li>
                <a href="#" class="inline-flex items-center justify-center gap-x-2"><span class="size-8 bg-primary-dark inline-flex items-center justify-center rounded-full">
                    <i class="hgi hgi-stroke hgi-instagram text-base text-white"></i> </span></a>
              </li>
              <li>
                <a href="#" class="inline-flex items-center justify-center gap-x-2 hover:translate-y-3"><span class="size-8 bg-primary-dark inline-flex items-center justify-center rounded-full">
                    <i class="hgi hgi-stroke hgi-twitter text-base text-white"></i> </span></a>
              </li>
            </ul>
          </div>
        </div>
      </div>
</div>
<!-- end sidebar -->