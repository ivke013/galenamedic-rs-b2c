    <!-- Footer Bottom Nav Start -->
    <div
      class="w-full z-80 bg-white border-t border-gray-300 block md:hidden fixed bottom-0 left-0 pb-3"
    >
      <div class="container">
        <ul class="flex items-center justify-between footer-bottom-nav -mt-px">
          <li class="group">
            <a
              href="{{ url('/') }}"
              class="footer-bottom-nav-btn flex items-center flex-col gap-y-1 border-t-2 border-transparent text-sm leading-[22px] text-light-primary-text px-[9px] pt-2.5 pb-1"
              ><span class="inline-flex items-center justify-center">
                <i
                  class="hgi hgi-stroke hgi-home-01 text-2xl leading-6 text-light-primary-text"
                ></i></span
              >{{ __('storefront::storefront.home') }}</a
            >
          </li>
          <li class="group">
            <a
              href="{{ route('cart.index') }}"
              class="footer-bottom-nav-btn flex items-center flex-col gap-y-1 border-t-2 border-transparent text-sm leading-[22px] text-light-primary-text px-[9px] pt-2.5 pb-1"
              ><span class="inline-flex items-center justify-center">
                <i
                  class="hgi hgi-stroke hgi-package-moving text-2xl leading-6 text-light-primary-text"
                ></i></span
              >{{ __('storefront::storefront.my_order') }}</a
            >
          </li>
          <li class="group">
            <a
              href="{{ auth()->check() ? route('account.wishlist.index') : '#' }}"
              class="footer-bottom-nav-btn flex items-center flex-col gap-y-1 border-t-2 border-transparent text-sm leading-[22px] text-light-primary-text px-[9px] pt-2.5 pb-1 {{ auth()->check() ? '' : 'login-page-btn' }}"
              ><span class="inline-flex items-center justify-center">
                <i
                  class="hgi hgi-stroke hgi-favourite text-2xl leading-6 text-light-primary-text"
                ></i></span
              >{{ __('storefront::storefront.wishlist') }}</a
            >
          </li>
          <li class="group">
            <a
              href="{{ auth()->check() ? route('account.index') : '#' }}"
              class="footer-bottom-nav-btn flex items-center flex-col gap-y-1 border-t-2 border-transparent text-sm leading-[22px] text-light-primary-text px-[9px] pt-2.5 pb-1 {{ auth()->check() ? '' : 'login-page-btn' }}"
              ><span class="inline-flex items-center justify-center">
                <i
                  class="hgi hgi-stroke hgi-user-circle text-2xl leading-6 text-light-primary-text"
                ></i></span
              >{{ __('storefront::storefront.my_account') }}</a
            >
          </li>
        </ul>
      </div>
    </div>
    <!-- Footer Bottom Nav End -->