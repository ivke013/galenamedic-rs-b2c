
    <!-- ========== HEADER Section Start ========== -->
    <header class="relative z-50">
      <?php
        $contactSettings = $contactSettings ?? null;
        $phoneFixed = $contactSettings?->phone_fixed ?? '';
        $phoneMobile = $contactSettings?->phone_mobile ?? '';
        $storePhone = $phoneFixed ?: $phoneMobile;
      ?>
      <style>
        .header-middle,
        .header-middle .container,
        .header-logo-wrapper { overflow: visible !important; }
        .header-logo-link { transform: scale(2.5); transform-origin: left center; display: block; }
        /* Reserve space for scaled logo (2.5x) so search bar does not overlap */
        .header-middle .header-logo-wrapper { min-width: 420px; }
        @media (min-width: 1280px) { .header-middle .header-logo-wrapper { min-width: 460px; } }
        @media (min-width: 1536px) { .header-middle .header-logo-wrapper { min-width: 520px; } }
        .sticky-header .container { overflow: visible !important; }
        .main-menu .mega-menu .mega-menu-col { align-self: start; min-width: 0; }
        .main-menu .mega-menu ul li a { padding: 0; display: block; line-height: 1.4; }
        .main-menu:not(.main-menu--mega-tabs) li.has-sub-item > .mega-menu { min-width: 800px; max-width: min(95vw, 1400px); width: max-content; overflow: visible; }
        .main-menu .mega-menu ul { margin: 0; padding: 0; }
        /* Mega tabs (left tabs + content + banner per tab) – veći dropdown container */
        .main-menu--mega-tabs .mega-tabs-item .mega-menu { width: auto; min-width: 960px; }
        @media (min-width: 992px) { .main-menu--mega-tabs .mega-tabs-item .mega-menu { max-width: 1100px; } }
        @media (min-width: 1200px) { .main-menu--mega-tabs .mega-tabs-item .mega-menu { max-width: 1320px; } }
        @media (min-width: 1400px) { .main-menu--mega-tabs .mega-tabs-item .mega-menu { max-width: 1520px; } }
        .main-menu--mega-tabs .mega-menu--tabs { display: none; }
        .main-menu--mega-tabs .mega-tabs-item:hover .mega-menu--tabs { display: block; }
        .main-menu--mega-tabs .mega-menu__inner { display: flex; min-height: 635px; }
        .main-menu--mega-tabs .mega-menu__tabs { width: 260px; flex-shrink: 0; background: var(--color-primary-darker); border-radius: 0.5rem 0 0 0.5rem; padding: 0.75rem 0; }
        .main-menu--mega-tabs .mega-menu__tab { display: flex; align-items: center; gap: 0.5rem; padding: 9px 1.25rem; color: rgba(255,255,255,0.88); font-size: 1rem; font-weight: 500; text-decoration: none; transition: background 0.2s, color 0.2s; text-transform: uppercase; }
        .main-menu--mega-tabs .mega-menu__tab .mega-menu__tab-arrow { margin-left: auto; font-size: 1.25rem; opacity: 0.75; }
        .main-menu--mega-tabs .mega-menu__tab:hover { background: color-mix(in oklab, var(--color-primary-light) 25%, transparent); color: rgba(255,255,255,0.95); }
        .main-menu--mega-tabs .mega-menu__tab.active { background: var(--color-primary-light); color: var(--color-primary-darker); }
        .main-menu--mega-tabs .mega-menu__tab.active .mega-menu__tab-arrow { opacity: 1; }
        .main-menu--mega-tabs .mega-menu__panels { flex: 1; background: #fff; border-radius: 0 0.5rem 0.5rem 0; min-width: 0; overflow: hidden; }
        .main-menu--mega-tabs .mega-menu__panel { display: none; flex: 1; min-height: 635px; }
        .main-menu--mega-tabs .mega-menu__panel.active { display: flex; }
        .main-menu--mega-tabs .mega-menu__panel-content { flex: 1; padding: 1.75rem 2rem; overflow-y: auto; min-width: 0; }
        .main-menu--mega-tabs .mega-menu__group-title { font-size: 0.8125rem; font-weight: 800; text-transform: uppercase; color: var(--color-primary-darker); margin: 1.5rem 0 0.75rem; padding-bottom: 0.4rem; letter-spacing: 0.08em; border-bottom: 1px solid rgba(4,83,92,0.2); }
        .main-menu--mega-tabs .mega-menu__group-title:first-child { margin-top: 0; }
        .main-menu--mega-tabs .mega-menu__section + .mega-menu__section .mega-menu__group-title { margin-top: 1.5rem; }
        .main-menu--mega-tabs .mega-menu__links { list-style: none; padding: 0; margin: 0; }
        .main-menu--mega-tabs .mega-menu__links li { margin: 0; }
        .main-menu--mega-tabs .mega-menu__links a { display: block; padding: 9px 0; font-size: 1rem; color: var(--color-light-primary-text); text-decoration: none; transition: color 0.2s; line-height: 1.5; }
        .main-menu--mega-tabs .mega-menu__links a:hover { color: var(--color-primary); }
        .main-menu--mega-tabs .mega-menu__banner { width: 280px; flex-shrink: 0; background: #f8f9fa; overflow: hidden; display: flex; flex-direction: column; }
        .main-menu--mega-tabs .mega-menu__banner-img { flex-shrink: 0; height: 200px; overflow: hidden; }
        .main-menu--mega-tabs .mega-menu__banner img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .main-menu--mega-tabs .mega-menu__banner-placeholder { width: 100%; height: 100%; min-height: 200px; background: rgba(145,158,171,0.08); display: flex; align-items: center; justify-content: center; color: rgba(145,158,171,0.4); font-size: 1rem; }
        .main-menu--mega-tabs .mega-menu__banner-body { flex: 1; padding: 1.25rem; display: flex; flex-direction: column; }
        .main-menu--mega-tabs .mega-menu__banner-desc { font-size: 0.9375rem; line-height: 1.6; color: #212529; margin-bottom: 1rem; }
        .main-menu--mega-tabs .mega-menu__banner-btn { display: inline-flex; align-items: center; justify-content: center; padding: 0.65rem 1.25rem; background: var(--color-primary-light); color: var(--color-primary-darker); font-size: 0.875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; border-radius: 0.25rem; text-decoration: none; transition: opacity 0.2s; }
        .main-menu--mega-tabs .mega-menu__banner-btn:hover { opacity: 0.9; }
        .main-menu--mega-tabs .mega-menu--tabs { padding: 0; overflow: hidden; }
        /* Top navigation: mega dropdown in columns (not classic narrow flyout) */
        /* Proširena hover zona ispod linka da miš ne „pukne“ pre nego što uđe u fiksirani panel */
        .header-bottom .main-menu > ul > li.has-mega-dropdown {
          position: static;
          padding-bottom: 18px;
          margin-bottom: -18px;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu {
          position: fixed !important;
          top: var(--mega-backdrop-top, var(--search-backdrop-top, 200px)) !important;
          left: 50% !important;
          right: auto;
          width: min(95vw, 1400px);
          border-radius: 0 !important;
          border: 1px solid #e9ecef;
          --tw-translate-x: 0 !important;
          --tw-translate-y: 0 !important;
          translate: 0 0 !important;
          transform: translate(-50%, 0);
          padding: 1.75rem;
          display: grid;
          grid-template-columns: repeat(var(--mega-cols, 3), minmax(0, 1fr));
          align-items: start;
          gap: 1.25rem 2.5rem;
          transition: opacity 0.22s ease, visibility 0.22s ease, transform 0.22s ease !important;
          visibility: hidden !important;
          opacity: 0 !important;
          pointer-events: none !important;
          z-index: 50;
          background: #fff;
          box-shadow: 0 18px 45px rgba(0, 0, 0, 0.14);
          max-height: min(70vh, 720px);
          overflow-y: auto;
          scrollbar-width: thin;
          scrollbar-color: #c8d1d8 transparent;
          transform: translate(-50%, 6px);
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu::-webkit-scrollbar { width: 10px; }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu::-webkit-scrollbar-thumb { background: #c8d1d8; border-radius: 99px; border: 2px solid transparent; background-clip: padding-box; }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu::-webkit-scrollbar-track { background: transparent; }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li {
          min-width: 0;
          padding-right: 0.15rem;
          position: relative;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li + li::before {
          content: '';
          position: absolute;
          left: -1.25rem;
          top: 0.2rem;
          bottom: 0.2rem;
          width: 1px;
          background: #edf1f4;
        }
        /* Iznad .mega-dropdown-backdrop (z-40); ceo li uključujući panel kao potomak drži :hover */
        .header-bottom .main-menu > ul > li.has-mega-dropdown:hover > ul.sub_menu_nav.down_menu {
          visibility: visible !important;
          opacity: 1 !important;
          pointer-events: auto !important;
          transform: translate(-50%, 0);
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > ul {
          visibility: visible !important;
          position: static !important;
          width: auto !important;
          opacity: 100% !important;
          translate: 0 0 !important;
          transform: none !important;
          background-color: transparent !important;
          box-shadow: none !important;
          border-radius: 0 !important;
          padding: 0 !important;
          margin: 0 !important;
          display: flex;
          flex-direction: column;
          gap: 0.35rem;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > a {
          display: block !important;
          padding: 0 0 0.65rem !important;
          font-size: 0.78rem !important;
          font-weight: 700 !important;
          text-decoration: none;
          color: #1f2d3d !important;
          line-height: 1.3;
          margin-bottom: 0.5rem;
          border-bottom: 1px solid #edf1f4;
          letter-spacing: 0.04em;
          text-transform: uppercase;
          word-break: break-word;
          text-wrap: pretty;
          max-width: none;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown:hover > a {
          color: var(--color-primary) !important;
          background: #fff !important;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > a > i { display: none !important; }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > ul > li > a {
          display: block !important;
          padding: 0.375rem 0.5rem !important;
          font-size: 14px !important;
          font-weight: 400 !important;
          line-height: 1.45 !important;
          color: #4a5560 !important;
          text-decoration: none !important;
          border-radius: 0.45rem;
          transition: background-color 0.2s ease, color 0.2s ease, transform 0.2s ease;
          text-wrap: pretty;
          max-width: 34ch;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > ul > li > a:hover {
          color: var(--color-primary) !important;
          background-color: rgba(0, 171, 85, 0.08);
          transform: translateX(2px);
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > ul > li > a:focus-visible,
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > a:focus-visible {
          outline: 2px solid color-mix(in oklab, var(--color-primary) 65%, white 35%);
          outline-offset: 2px;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu::after {
          content: '';
          position: sticky;
          left: 0;
          right: 0;
          bottom: 0;
          display: block;
          height: 28px;
          pointer-events: none;
          background: linear-gradient(to bottom, rgba(255, 255, 255, 0), rgba(255, 255, 255, 0.96));
          margin-top: -28px;
        }
        @media (max-width: 1400px) {
          .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu {
            width: min(96vw, 1280px);
            gap: 1rem 1.75rem;
            padding: 1.35rem 1.4rem;
          }
          .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li + li::before {
            left: -0.9rem;
          }
          .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > a {
            font-size: 0.74rem !important;
            letter-spacing: 0.03em;
          }
          .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > ul > li > a {
            font-size: 13.5px !important;
            line-height: 1.4 !important;
          }
        }
        /* Never show deeper (4th+) flyout levels inside mega dropdown */
        .header-bottom .main-menu > ul > li.has-mega-dropdown > ul.sub_menu_nav.down_menu > li > ul > li > ul {
          display: none !important;
          visibility: hidden !important;
        }
        .header-bottom .main-menu > ul > li.has-mega-dropdown ul li.has-sub-item > a > i {
          display: none !important;
        }
        /* Mega dropdown backdrop – starts below header */
        .mega-dropdown-backdrop {
          position: fixed;
          top: var(--mega-backdrop-top, var(--search-backdrop-top, 200px));
          left: 0;
          right: 0;
          bottom: 0;
          z-index: 40;
          background: rgba(0, 0, 0, 0.35);
          opacity: 0;
          pointer-events: none;
          transition: opacity 0.25s ease;
        }
        .header-bottom:has(.main-menu > ul > li.has-mega-dropdown:hover) .mega-dropdown-backdrop {
          opacity: 1;
          pointer-events: auto;
        }
        /* Search dropdown backdrop – dims only content below header, not the header itself */
        .search-backdrop { position: fixed; top: var(--search-backdrop-top, 200px); left: 0; right: 0; bottom: 0; z-index: 8; background: rgba(0,0,0,0.35); transition: opacity 0.25s ease; }
        .search-backdrop[data-state="close"] { opacity: 0; pointer-events: none; }
        .search-backdrop[data-state="open"] { opacity: 1; pointer-events: auto; }
        .search-input-container .search-result-container { z-index: 9; }
      </style>
      <!-- header-top start -->
      <div class="bg-primary header-top relative z-50">
        <div class="container">
          <div class="flex items-center xl:justify-between justify-center">
            <div class="xl:flex items-center gap-x-6 hidden">
              <p
                class="flex items-center gap-x-2 text-white text-sm leading-[22px]"
              >
                <span
                  ><i
                    class="hgi hgi-stroke hgi-customer-support text-xl text-white"
                  ></i>
                </span>
                <?php echo e(__('storefront::storefront.customer_support')); ?>

                <?php if($storePhone): ?>
                <a
                  href="tel:<?php echo e(preg_replace('/\s+/', '', $storePhone)); ?>"
                  class="bg-warning py-px px-2 text-xs leading-4.5 rounded-[60px] text-gray-800"
                  ><?php echo e($phoneFixed ?: $phoneMobile); ?></a
                >
                <?php endif; ?>
              </p>
              <div>
                <ul class="flex items-center gap-x-[19px]">
                  <li class="relative group">
                    <?php
                      $currentLocale = app()->getLocale();
                      $storefrontLocales = config('app.available_locales', ['en', 'sr']);
                      $localeLabels = ['en' => __('storefront::storefront.lang_english'), 'sr' => __('storefront::storefront.lang_serbian')];
                    ?>
                    <a
                      href="#"
                      class="text-sm leading-[22px] text-white inline-flex items-center gap-x-2 pr-[19px] py-3.5"
                      ><span
                        class="inline-flex items-center justify-center size-7 bg-primary-darker rounded-full"
                        ><i
                          class="hgi hgi-stroke hgi-language-circle text-xl text-white"
                        ></i>
                      </span>
                      <?php echo e($localeLabels[$currentLocale] ?? $currentLocale); ?>

                      <span class="inline-flex items-center justify-center"
                        ><i
                          class="hgi hgi-stroke hgi-arrow-down-01 text-xl text-white"
                        ></i>
                      </span>
                    </a>

                    <ul
                      class="absolute left-0 top-full py-2 z-50 w-[250px] max-w-[250px] bg-white rounded-lg shadow-dark-z-24 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform translate-y-4 group-hover:translate-y-0"
                    >
                      <?php $__currentLoopData = $storefrontLocales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $locale): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                      <li class="py-2 px-4 group/item">
                        <a
                          href="<?php echo e(route('storefront.language.switch', $locale)); ?>"
                          class="flex items-center gap-x-2 relative text-light-primary-text group-hover/item:text-primary <?php echo e($currentLocale === $locale ? 'font-semibold text-primary' : ''); ?>"
                          ><span
                            class="w-8 h-8 bg-[#F0F0F0] group-hover/item:bg-[#00AB55]/8 inline-flex items-center justify-center rounded-full overflow-hidden"
                          >
                            <?php if($locale === 'en'): ?>
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                              <g clip-path="url(#clip-lang-en)">
                                <path d="M8 16C12.4183 16 16 12.4183 16 8C16 3.58172 12.4183 0 8 0C3.58172 0 0 3.58172 0 8C0 12.4183 3.58172 16 8 16Z" fill="#F0F0F0"/>
                                <path d="M7.65186 7.99999H15.9997C15.9997 7.27793 15.9034 6.57843 15.7241 5.91302H7.65186V7.99999Z" fill="#D80027"/>
                                <path d="M7.65186 3.82568H14.8255C14.3358 3.02655 13.7096 2.32021 12.9795 1.73871H7.65186V3.82568Z" fill="#D80027"/>
                                <path d="M7.99989 16C9.88268 16 11.6132 15.3492 12.9798 14.2609H3.02002C4.38658 15.3492 6.11711 16 7.99989 16Z" fill="#D80027"/>
                                <path d="M1.17398 12.1733H14.8256C15.2188 11.5317 15.5237 10.8305 15.7242 10.0863H0.275391C0.475922 10.8305 0.780828 11.5317 1.17398 12.1733Z" fill="#D80027"/>
                                <path d="M3.70575 1.24931H4.43478L3.75666 1.74197L4.01569 2.53912L3.33759 2.04647L2.6595 2.53912L2.88325 1.85047C2.28619 2.34781 1.76287 2.9305 1.33162 3.57975H1.56522L1.13356 3.89334C1.06631 4.00553 1.00181 4.1195 0.94 4.23516L1.14612 4.86956L0.761563 4.59016C0.665969 4.79269 0.578531 4.99978 0.499938 5.21119L0.727031 5.91019H1.56522L0.887094 6.40284L1.14612 7.2L0.468031 6.70734L0.0618437 7.00247C0.0211875 7.32928 0 7.66216 0 8H8C8 3.58175 8 3.06087 8 0C6.41963 0 4.94641 0.458438 3.70575 1.24931Z" fill="#0052B4"/>
                              </g>
                              <defs><clipPath id="clip-lang-en"><rect width="16" height="16" fill="white"/></clipPath></defs>
                            </svg>
                            <?php else: ?>
                            
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                              <rect width="16" height="16" fill="#C6363C"/>
                              <rect y="5.33" width="16" height="5.34" fill="#0C4076"/>
                              <rect y="10.67" width="16" height="5.33" fill="#fff"/>
                            </svg>
                            <?php endif; ?>
                          </span>
                          <?php echo e($localeLabels[$locale] ?? $locale); ?>

                        </a>
                      </li>
                      <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </ul>
                  </li>
                </ul>
              </div>
            </div>
            <div class="text-center py-3.5">
              <p
                class="flex items-center justify-center gap-x-2 text-white text-sm leading-[22px] font-dm-sans"
              >
                <span class="inline-flex items-center" aria-hidden="true"
                  ><i class="hgi hgi-stroke hgi-megaphone-01 text-white text-xl"></i></span
                ><span><?php echo e(__('storefront::storefront.topheader_msg')); ?></span>
              </p>
            </div>

            <div class="hidden xl:flex">
              <ul class="flex items-center text-white">
                <?php if(auth()->guard()->guest()): ?>
                <li>
                  <a
                    href="<?php echo e(route('login')); ?>"
                    class="text-sm leading-[22px] text-white pr-[19px] mr-[19px] py-3.5 relative after:absolute after:h-7.5 after:w-px after:bg-primary-light after:right-0 after:top-1/2 after:-translate-y-1/2"
                    ><?php echo e(__('storefront::storefront.login')); ?></a
                  >
                </li>
                <?php endif; ?>
              </ul>
            </div>
          </div>
        </div>
      </div>
      <!-- header-top End -->

      <!-- header-middle Start -->
      <div
        class="py-4 border border-gray-300 xl:border-0 hidden xl:block header-middle relative z-40"
      >
        <div class="container">
          <!-- For Desktop Screen Start -->
          <div class="xl:flex items-center hidden">
            <div class="header-logo-wrapper flex-shrink-0 flex items-center" style="min-height: 4rem;">
              <a href="<?php echo e(url('/')); ?>" class="header-logo-link">
                <img src="<?php echo e(current_theme_asset_url('assets/images/logo.svg')); ?>" alt="Logo" class="block h-12 w-auto max-w-[180px] object-contain md:h-14 md:max-w-[220px]" width="200" height="64" />
              </a>
            </div>
            <div class="flex items-center w-full justify-end gap-x-[54px] min-w-0">
              <div
                class="relative search-input-container w-full xl:max-w-[480px] 2xl:max-w-[600px]"
                data-search-suggest-url="<?php echo e(route('storefront.search.suggest')); ?>"
                data-search-index-url="<?php echo e(route('storefront.search.index')); ?>"
                data-search-record-url="<?php echo e(Route::has('storefront.search.record') ? route('storefront.search.record') : ''); ?>"
                data-search-guest="<?php echo e(auth()->check() ? '0' : '1'); ?>"
                data-search-history-cleared-msg="<?php echo e(__('storefront::storefront.search_history_cleared')); ?>"
              >
                <div class="input-group px-4 pt-3 pb-3 rounded-[100px] flex items-center">
                  <input
                    type="text"
                    class="peer form-control header-search-input placeholder-transparent focus:placeholder-transparent flex-1 min-w-0"
                    placeholder="<?php echo e(__('storefront::storefront.search_placeholder')); ?>"
                    id="desktop-search"
                    autocomplete="off"
                  />
                  <label
                    for="desktop-search"
                    class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 pointer-events-none"
                  >
                    <?php echo e(__('storefront::storefront.search_placeholder')); ?>

                  </label>
                  <button type="button" class="header-search-clear size-8 flex items-center justify-center rounded-full hover:bg-gray-100 text-gray-500 hover:text-gray-700 shrink-0 order-3 hidden" aria-label="<?php echo e(__('storefront::storefront.reset_history')); ?>">
                    <i class="hgi hgi-stroke hgi-cancel-01 text-xl"></i>
                  </button>
                  <a href="<?php echo e(route('storefront.search.index')); ?>" class="header-search-submit size-10 flex items-center justify-center rounded-full text-gray-500 hover:text-primary shrink-0 order-4" aria-label="<?php echo e(__('storefront::storefront.search')); ?>">
                    <i class="hgi hgi-stroke hgi-search-01 text-xl"></i>
                  </a>
                </div>

                <div class="search-backdrop" data-state="close" aria-hidden="true"></div>
                <div
                  data-state="close"
                  class="search-result-container p-4 absolute w-full top-[calc(100%+10px)] left-0 border border-gray-300 shadow-light-z-12 bg-white rounded-3xl z-9 transform data-[state=close]:translate-y-4 data-[state=close]:opacity-0 data-[state=close]:invisible transition-all duration-300 ease-[cubic-bezier(0.645,0.045,0.355,1)] data-[state=open]:translate-y-0 data-[state=open]:opacity-100 data-[state=open]:visible"
                >
                  <div class="search-result-body">
                    <p class="text-sm text-light-secondary-text py-3"><?php echo e(__('storefront::storefront.recent_search')); ?></p>
                  </div>
                </div>
              </div>

              <div class="flex items-center gap-x-6 shrink-0">
                <ul class="flex items-center gap-x-6">
                  <?php if(auth()->guard()->check()): ?>
                  <li class="flex items-center gap-x-4 cursor-pointer relative group z-[60]">
                    <span class="inline-flex items-center justify-center bg-warning w-12 h-12 rounded-full shrink-0">
                      <i class="hgi hgi-stroke hgi-user text-2xl text-light-primary-text"></i>
                    </span>
                    <span class="text-base leading-6 text-light-primary-text"><?php echo e(__('storefront::storefront.account')); ?></span>
                    <span><i class="hgi hgi-stroke hgi-arrow-down-01 text-2xl text-light-primary-text"></i></span>
                    <ul class="absolute right-0 top-full pt-3 -mt-3 py-2 z-[100] w-[320px] min-w-[320px] bg-white rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 transform translate-y-0 border border-gray-200"
                      style="box-shadow: 0 10px 40px rgba(0,0,0,0.12);">
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('account.index')); ?>" class="flex items-center py-2 gap-x-2 text-light-primary-text group-hover/item:text-primary whitespace-nowrap">
                          <span class="w-8 h-8 flex-shrink-0 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-dashboard-square-01 text-base"></i></span>
                          <span><?php echo e(__('storefront::storefront.account_dashboard_title')); ?></span>
                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('account.orders.index')); ?>" class="flex items-center py-2 gap-x-2 text-light-primary-text group-hover/item:text-primary whitespace-nowrap">
                          <span class="w-8 h-8 flex-shrink-0 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-package-moving text-base"></i></span>
                          <span><?php echo e(__('storefront::storefront.account_orders')); ?></span>
                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('account.addresses.index')); ?>" class="flex items-center py-2 gap-x-2 text-light-primary-text group-hover/item:text-primary whitespace-nowrap">
                          <span class="w-8 h-8 flex-shrink-0 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-location-01 text-base"></i></span>
                          <span><?php echo e(__('storefront::storefront.account_addresses')); ?></span>
                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('account.downloads.index')); ?>" class="flex items-center py-2 gap-x-2 text-light-primary-text group-hover/item:text-primary whitespace-nowrap">
                          <span class="w-8 h-8 flex-shrink-0 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-download-01 text-base"></i></span>
                          <span><?php echo e(__('storefront::storefront.account_downloads')); ?></span>
                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('account.reviews.index')); ?>" class="flex items-center py-2 gap-x-2 text-light-primary-text group-hover/item:text-primary whitespace-nowrap">
                          <span class="w-8 h-8 flex-shrink-0 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-star text-base"></i></span>
                          <span><?php echo e(__('storefront::storefront.account_reviews')); ?></span>
                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('account.profile.edit')); ?>" class="flex items-center py-2 gap-x-2 text-light-primary-text group-hover/item:text-primary whitespace-nowrap">
                          <span class="w-8 h-8 flex-shrink-0 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-user text-base"></i></span>
                          <span><?php echo e(__('storefront::storefront.account_profile')); ?></span>
                        </a>
                      </li>
                      <li class="border-t border-gray-200 mt-1 pt-1 px-4">
                        <form method="POST" action="<?php echo e(route('logout')); ?>">
                          <?php echo csrf_field(); ?>
                          <button type="submit" class="flex items-center py-2 gap-x-2 w-full text-left text-light-primary-text hover:text-red-600 whitespace-nowrap cursor-pointer">
                            <span class="w-8 h-8 flex-shrink-0 bg-[#F0F0F0] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-login-circle-02 text-base"></i></span>
                            <span><?php echo e(__('storefront::storefront.account_log_out')); ?></span>
                          </button>
                        </form>
                      </li>
                    </ul>
                  </li>
                  <?php else: ?>
                  <li class="flex items-center gap-x-4 cursor-pointer relative group">
                    <span class="inline-flex items-center justify-center bg-warning w-12 h-12 rounded-full shrink-0">
                      <i class="hgi hgi-stroke hgi-lock-sync-01 text-2xl text-light-primary-text"></i>
                    </span>
                    <span class="text-base leading-6 text-light-primary-text"><?php echo e(__('storefront::storefront.log_in')); ?></span>
                    <span><i class="hgi hgi-stroke hgi-arrow-down-01 text-2xl text-light-primary-text"></i></span>
                    <ul class="absolute right-0 top-full py-2 z-10 w-[250px] max-w-[250px] bg-white rounded-lg shadow-dark-z-24 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-300 transform translate-y-4 group-hover:translate-y-0">
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('login')); ?>" class="flex items-center py-2 gap-x-2 relative text-light-primary-text group-hover/item:text-primary">
                          <span class="w-8 h-8 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-lock-sync-01 text-base text-light-primary-text group-hover/item:text-primary"></i></span>
                          <?php echo e(__('storefront::storefront.login')); ?>

                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('register')); ?>" class="register-page-btn flex items-center py-2 gap-x-2 relative text-light-primary-text group-hover/item:text-primary">
                          <span class="w-8 h-8 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-id text-base text-light-primary-text group-hover/item:text-primary"></i></span>
                          <?php echo e(__('storefront::storefront.register')); ?>

                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="<?php echo e(route('password.request')); ?>" class="forgot-password-page-btn flex items-center py-2 gap-x-2 relative text-light-primary-text group-hover/item:text-primary">
                          <span class="w-8 h-8 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-access text-base text-light-primary-text group-hover/item:text-primary"></i></span>
                          <?php echo e(__('storefront::storefront.forget_password_menu')); ?>

                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="#" class="reset-password-page-btn flex items-center py-2 gap-x-2 relative text-light-primary-text group-hover/item:text-primary">
                          <span class="w-8 h-8 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-password-validation text-base text-light-primary-text group-hover/item:text-primary"></i></span>
                          <?php echo e(__('storefront::storefront.set_password')); ?>

                        </a>
                      </li>
                      <li class="px-4 group/item">
                        <a href="#" class="otp-verification-page-btn flex items-center py-2 gap-x-2 relative text-light-primary-text group-hover/item:text-primary">
                          <span class="w-8 h-8 bg-[#F0F0F0] group-hover/item:bg-[rgba(0,171,85,0.08)] inline-flex items-center justify-center rounded-full"><i class="hgi hgi-stroke hgi-mobile-protection text-base text-light-primary-text group-hover/item:text-primary"></i></span>
                          <?php echo e(__('storefront::storefront.otp_verification')); ?>

                        </a>
                      </li>
                    </ul>
                  </li>
                  <?php endif; ?>
                  <li class="flex items-center">
                    <?php if(auth()->guard()->check()): ?>
                    <button type="button" class="flex items-center gap-x-4 cursor-pointer wishlist-sidebar-btn" aria-label="<?php echo e(__('storefront::storefront.wishlist')); ?>">
                      <span class="inline-flex items-center justify-center bg-warning w-12 h-12 rounded-full shrink-0">
                        <i class="hgi hgi-stroke hgi-favourite text-2xl text-light-primary-text"></i>
                      </span>
                      <?php $wishlistCount = (int) ($wishlistItemCount ?? 0); ?>
                      <span class="flex flex-col items-start text-sm leading-[22px] text-light-secondary-text">
                        <?php echo e(__('storefront::storefront.wishlist')); ?>

                        <span id="header-wishlist-count" class="text-base leading-6 text-light-primary-text"><?php echo e(__('storefront::storefront.cart_items', ['count' => (string) $wishlistCount])); ?></span>
                      </span>
                    </button>
                    <?php else: ?>
                    <a href="<?php echo e(route('login')); ?>" class="flex items-center gap-x-4 cursor-pointer" aria-label="<?php echo e(__('storefront::storefront.wishlist')); ?>">
                      <span class="inline-flex items-center justify-center bg-warning w-12 h-12 rounded-full shrink-0">
                        <i class="hgi hgi-stroke hgi-favourite text-2xl text-light-primary-text"></i>
                      </span>
                      <span class="flex flex-col items-start text-sm leading-[22px] text-light-secondary-text">
                        <?php echo e(__('storefront::storefront.wishlist')); ?>

                        <span id="header-wishlist-count" class="text-base leading-6 text-light-primary-text">0</span>
                      </span>
                    </a>
                    <?php endif; ?>
                  </li>
                  <li class="flex items-center">
                    <button
                      class="flex items-center gap-x-4 cursor-pointer cart-sidebar-btn"
                    >
                      <span class="inline-flex items-center justify-center bg-warning w-12 h-12 rounded-full shrink-0">
                        <i class="hgi hgi-stroke hgi-shopping-cart-02 text-2xl text-light-primary-text"></i>
                      </span>
                      <?php $cartCount = (int) ($cartItemCount ?? 0); ?>
                      <span class="flex flex-col items-start text-sm leading-[22px] text-light-secondary-text">
                        <?php echo e(__('storefront::storefront.shopping_cart')); ?>

                        <span id="header-cart-count" class="text-base leading-6 text-light-primary-text"><?php echo e(__('storefront::storefront.cart_items', ['count' => (string) $cartCount])); ?></span>
                      </span>
                    </button>
                  </li>
                </ul>
              </div>
            </div>
          </div>
          <!-- FOr Desktop Screen End -->
        </div>
      </div>
      <!-- header-middle End -->

      <!-- Mobile Menu Start -->
      <div class="border border-gray-300 xl:border-0 sticky-header">
        <div class="pb-4 pt-3 block xl:hidden">
          <div class="container">
            <div class="flex justify-between items-center">
              <div>
                <button
                  class="btn btn-default outline shadow-none size-12 rounded-[50px]"
                  id="sidebar-menu-btn"
                >
                  <svg
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                  >
                    <path
                      d="M20 12L10 12"
                      stroke="#212529"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                    <path
                      d="M20 5L4 5"
                      stroke="#212529"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                    <path
                      d="M20 19L4 19"
                      stroke="#212529"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                  </svg>
                </button>
              </div>
              <div class="header-logo-wrapper flex-shrink-0 flex items-center" style="min-height: 4rem;">
                <a href="<?php echo e(url('/')); ?>" class="header-logo-link">
                  <img
                    src="<?php echo e(current_theme_asset_url('assets/images/logo.svg')); ?>"
                    alt="Logo"
                    class="block h-12 w-auto max-w-[180px] object-contain md:h-14 md:max-w-[220px]"
                    width="200"
                    height="64"
                  />
                </a>
              </div>
              <div class="xl:hidden flex items-center gap-x-4">
                <?php if(auth()->guard()->check()): ?>
                <button type="button" class="btn bg-warning-light size-12 rounded-[50px] inline-flex items-center justify-center wishlist-sidebar-btn" aria-label="<?php echo e(__('storefront::storefront.wishlist')); ?>">
                  <i class="hgi hgi-stroke hgi-favourite text-light-primary-text text-2xl leading-6"></i>
                </button>
                <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" class="btn bg-warning-light size-12 rounded-[50px] inline-flex items-center justify-center" aria-label="<?php echo e(__('storefront::storefront.wishlist')); ?>">
                  <i class="hgi hgi-stroke hgi-favourite text-light-primary-text text-2xl leading-6"></i>
                </a>
                <?php endif; ?>
                <button
                  class="btn bg-warning-light size-12 rounded-[50px] cart-sidebar-btn"
                >
                  <i class="hgi hgi-stroke hgi-shopping-cart-01 text-light-primary-text text-2xl leading-6"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <div class="pb-4 block xl:hidden">
          <div class="container">
            <div>
              <div class="relative search-input-container" data-search-suggest-url="<?php echo e(route('storefront.search.suggest')); ?>" data-search-index-url="<?php echo e(route('storefront.search.index')); ?>" data-search-record-url="<?php echo e(Route::has('storefront.search.record') ? route('storefront.search.record') : ''); ?>" data-search-guest="<?php echo e(auth()->check() ? '0' : '1'); ?>" data-search-history-cleared-msg="<?php echo e(__('storefront::storefront.search_history_cleared')); ?>">
                <div class="input-group w-full px-4 py-3 rounded-[100px] flex items-center">
                  <input
                    type="text"
                    id="mobile-search"
                    class="peer form-control header-search-input placeholder-transparent focus:placeholder-transparent flex-1 min-w-0"
                    placeholder="<?php echo e(__('storefront::storefront.search_placeholder')); ?>"
                    autocomplete="off"
                  />
                  <label
                    for="mobile-search"
                    class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1 pointer-events-none"
                  >
                    <?php echo e(__('storefront::storefront.search_placeholder')); ?>

                  </label>
                  <button type="button" class="header-search-clear size-8 flex items-center justify-center rounded-full hover:bg-gray-100 text-gray-500 shrink-0 order-3 hidden" aria-label="<?php echo e(__('storefront::storefront.reset_history')); ?>">
                    <i class="hgi hgi-stroke hgi-cancel-01 text-xl"></i>
                  </button>
                  <a href="<?php echo e(route('storefront.search.index')); ?>" class="header-search-submit size-10 flex items-center justify-center rounded-full text-gray-500 hover:text-primary shrink-0 order-4" aria-label="<?php echo e(__('storefront::storefront.search')); ?>">
                    <i class="hgi hgi-stroke hgi-search-01 text-2xl leading-6"></i>
                  </a>
                </div>
                <div class="search-backdrop" data-state="close" aria-hidden="true"></div>
                <div
                  data-state="close"
                  class="search-result-container p-4 absolute w-full top-[calc(100%+10px)] left-0 border border-gray-300 shadow-light-z-12 bg-white rounded-3xl z-9 transform data-[state=close]:translate-y-4 data-[state=close]:opacity-0 data-[state=close]:invisible transition-all duration-300 ease-[cubic-bezier(0.645,0.045,0.355,1)] data-[state=open]:translate-y-0 data-[state=open]:opacity-100 data-[state=open]:visible"
                >
                  <div class="search-result-body">
                    <p class="text-sm text-light-secondary-text py-3"><?php echo e(__('storefront::storefront.recent_search')); ?></p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <!-- Mobile Menu End -->

      <!-- header-bottom End -->
      <div
        class="border border-gray-300 hidden xl:flex header-bottom sticky-header border-r-0 border-l-0"
      >
        <div class="mega-dropdown-backdrop" aria-hidden="true"></div>
        <div class="container">
          <div class="hidden relative items-center justify-between xl:flex">
            <?php echo $__env->make('partials.meni-original', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <div>
              <p class="xl:flex lg:items-center gap-x-4 hidden">
                <span
                  class="size-12 inline-flex items-center justify-center rounded-full transition-colors duration-300 bg-[rgba(145,158,171,0.08)]"
                >
                  <i
                    class="hgi hgi-stroke hgi-customer-support text-2xl text-light-primary-text"
                  ></i>
                </span>
                <span class="flex flex-col text-sm leading-[22px]">
                  <?php echo e(__('storefront::storefront.support_24_7')); ?>

                  <span class="text-base leading-6 text-light-primary-text"
                    ><?php echo e($storePhone ?: '—'); ?></span
                  >
                </span>
              </p>
            </div>
          </div>
        </div>
      </div>
      <!-- header-bottom End -->
    </header>
    <script>
    (function() {
      function debugMega(hypothesisId, message, data) {
        // #region agent log
        fetch('http://127.0.0.1:7754/ingest/fe37719c-bf24-49fa-81d6-51a4f3ef2a59',{method:'POST',headers:{'Content-Type':'application/json','X-Debug-Session-Id':'c7dda4'},body:JSON.stringify({sessionId:'c7dda4',runId:'pre-fix',hypothesisId:hypothesisId,location:'header.blade.php:mega-menu',message:message,data:data||{},timestamp:Date.now()})}).catch(()=>{});
        // #endregion
      }

      function setBackdropTops() {
        var header = document.querySelector('header');
        if (header) {
          var headerBottom = header.getBoundingClientRect().bottom;
          document.documentElement.style.setProperty('--search-backdrop-top', Math.max(0, Math.round(headerBottom)) + 'px');
        }
        var headerBottomBar = document.querySelector('.header-bottom');
        if (headerBottomBar) {
          var megaRect = headerBottomBar.getBoundingClientRect();
          var megaTop = megaRect.bottom;
          var minStickyTop = headerBottomBar.offsetHeight || 0;
          if (megaTop < minStickyTop) {
            megaTop = minStickyTop;
          }
          document.documentElement.style.setProperty('--mega-backdrop-top', Math.max(0, Math.round(megaTop)) + 'px');
          var openPanel = document.querySelector('.header-bottom .main-menu > ul > li.has-mega-dropdown:hover > ul.sub_menu_nav.down_menu');
          var firstHeading = openPanel ? openPanel.querySelector(':scope > li > a') : null;
          var openPanelRect = openPanel ? openPanel.getBoundingClientRect() : null;
          var firstHeadingRect = firstHeading ? firstHeading.getBoundingClientRect() : null;
          debugMega('H1', 'setBackdropTops computed', {
            headerBottomBarBottom: Math.round(megaRect.bottom),
            minStickyTop: minStickyTop,
            appliedMegaTop: Math.round(megaTop),
            cssMegaBackdropTop: getComputedStyle(document.documentElement).getPropertyValue('--mega-backdrop-top').trim() || null,
            hasOpenPanel: !!openPanel,
            openPanelTop: openPanelRect ? Math.round(openPanelRect.top) : null,
            openPanelScrollTop: openPanel ? Math.round(openPanel.scrollTop) : null,
            firstHeadingTop: firstHeadingRect ? Math.round(firstHeadingRect.top) : null,
            firstHeadingDeltaFromPanel: (openPanelRect && firstHeadingRect) ? Math.round(firstHeadingRect.top - openPanelRect.top) : null
          });
        }
      }
      if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setBackdropTops);
      else setBackdropTops();
      window.addEventListener('resize', setBackdropTops);
      window.addEventListener('scroll', setBackdropTops, { passive: true });
    })();
    document.addEventListener('DOMContentLoaded', function() {
      function debugMegaBg(runId, reason, panel) {
        if (!panel) return;
        var panelStyles = getComputedStyle(panel);
        // #region agent log
        fetch('http://127.0.0.1:7754/ingest/fe37719c-bf24-49fa-81d6-51a4f3ef2a59',{method:'POST',headers:{'Content-Type':'application/json','X-Debug-Session-Id':'6801e5'},body:JSON.stringify({sessionId:'6801e5',runId:runId,hypothesisId:'H_BG',location:'header.blade.php:debugMegaBg',message:'mega dropdown background snapshot',data:{reason:reason,backgroundColor:panelStyles.backgroundColor,boxShadow:panelStyles.boxShadow,borderColor:panelStyles.borderColor},timestamp:Date.now()})}).catch(function(){});
        // #endregion
      }

      function logMegaHeadingWrap(reason) {
        var panel = document.querySelector('.header-bottom .main-menu > ul > li.has-mega-dropdown:hover > ul.sub_menu_nav.down_menu');
        if (!panel) return;
        var headings = panel.querySelectorAll(':scope > li > a');
        if (!headings.length) return;
        var wrapped = 0;
        var maxRatio = 0;
        headings.forEach(function (a) {
          var h = a.getBoundingClientRect().height;
          if (h > 28) wrapped++;
          var ratio = a.scrollWidth && a.clientWidth ? (a.scrollWidth / Math.max(1, a.clientWidth)) : 1;
          if (ratio > maxRatio) maxRatio = ratio;
        });
        // #region agent log
        fetch('http://127.0.0.1:7754/ingest/fe37719c-bf24-49fa-81d6-51a4f3ef2a59',{method:'POST',headers:{'Content-Type':'application/json','X-Debug-Session-Id':'c7dda4'},body:JSON.stringify({sessionId:'c7dda4',runId:'pre-fix',hypothesisId:'H10',location:'header.blade.php:mega-menu',message:'heading wrap probe',data:{reason:reason,headingsCount:headings.length,wrappedCount:wrapped,maxOverflowRatio:Number(maxRatio.toFixed(3)),headingFontSize:getComputedStyle(headings[0]).fontSize},timestamp:Date.now()})}).catch(()=>{});
        // #endregion
      }

      document.querySelectorAll('.header-bottom .main-menu > ul > li.has-mega-dropdown').forEach(function(item) {
        item.addEventListener('mouseenter', function() {
          var headerBottomBar = document.querySelector('.header-bottom');
          if (!headerBottomBar) return;
          var megaTop = headerBottomBar.getBoundingClientRect().bottom;
          document.documentElement.style.setProperty('--mega-backdrop-top', Math.max(0, Math.round(megaTop)) + 'px');
          var panel = item.querySelector('ul.sub_menu_nav.down_menu');
          debugMegaBg('pre-fix', 'mouseenter', panel);
          var heading = panel ? panel.querySelector(':scope > li > a') : null;
          var panelRect = panel ? panel.getBoundingClientRect() : null;
          var headingRect = heading ? heading.getBoundingClientRect() : null;
          // #region agent log
          fetch('http://127.0.0.1:7754/ingest/fe37719c-bf24-49fa-81d6-51a4f3ef2a59',{method:'POST',headers:{'Content-Type':'application/json','X-Debug-Session-Id':'c7dda4'},body:JSON.stringify({sessionId:'c7dda4',runId:'pre-fix',hypothesisId:'H2',location:'header.blade.php:mega-menu',message:'mega dropdown mouseenter snapshot',data:{hasPanel:!!panel,panelTop:panelRect?Math.round(panelRect.top):null,panelBottom:panelRect?Math.round(panelRect.bottom):null,panelOverflowY:panel?getComputedStyle(panel).overflowY:null,panelTransform:panel?getComputedStyle(panel).transform:null,headingPosition:heading?getComputedStyle(heading).position:null,headingTopStyle:heading?getComputedStyle(heading).top:null,headingBg:heading?getComputedStyle(heading).backgroundColor:null,headingZ:heading?getComputedStyle(heading).zIndex:null,headingTop:headingRect?Math.round(headingRect.top):null},timestamp:Date.now()})}).catch(()=>{});
          // #endregion

          if (panel && !panel.dataset.debugScrollBound) {
            panel.dataset.debugScrollBound = '1';
            panel.addEventListener('scroll', function() {
              if (panel.dataset.debugScrollLogged === String(panel.scrollTop)) {
                return;
              }
              panel.dataset.debugScrollLogged = String(panel.scrollTop);
              var firstHeading = panel.querySelector(':scope > li > a');
              var pRect = panel.getBoundingClientRect();
              var hRect = firstHeading ? firstHeading.getBoundingClientRect() : null;
              // #region agent log
              fetch('http://127.0.0.1:7754/ingest/fe37719c-bf24-49fa-81d6-51a4f3ef2a59',{method:'POST',headers:{'Content-Type':'application/json','X-Debug-Session-Id':'c7dda4'},body:JSON.stringify({sessionId:'c7dda4',runId:'pre-fix',hypothesisId:'H3',location:'header.blade.php:mega-menu',message:'mega dropdown scroll snapshot',data:{scrollTop:Math.round(panel.scrollTop),panelTop:Math.round(pRect.top),headingTop:hRect?Math.round(hRect.top):null,headingDeltaFromPanel:hRect?Math.round(hRect.top-pRect.top):null},timestamp:Date.now()})}).catch(()=>{});
              // #endregion
            }, { passive: true });
          }
          logMegaHeadingWrap('mouseenter');
        });
      });
      window.addEventListener('resize', function () {
        logMegaHeadingWrap('resize');
      });
      document.querySelectorAll('.mega-menu--tabs').forEach(function(container) {
        var tabs = container.querySelectorAll('.mega-menu__tab');
        var panels = container.querySelectorAll('.mega-menu__panel');
        tabs.forEach(function(tab) {
          tab.addEventListener('mouseenter', function(e) {
            e.preventDefault();
            var idx = this.getAttribute('data-tab');
            tabs.forEach(function(t) { t.classList.remove('active'); });
            panels.forEach(function(p) { p.classList.remove('active'); });
            this.classList.add('active');
            var panel = container.querySelector('.mega-menu__panel[data-panel="' + idx + '"]');
            if (panel) panel.classList.add('active');
          });
        });
      });
    });
    </script>
    <!-- ========== HEADER Section End ========== --><?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/header.blade.php ENDPATH**/ ?>