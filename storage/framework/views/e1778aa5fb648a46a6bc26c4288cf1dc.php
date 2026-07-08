
    <!-- ========== Footer Section Start ========== -->
    <footer
      class="md:pb-15 pb-[100px] bg-primary-darker pt-40 xl:rounded-tr-[22px] xl:rounded-tl-[22px]"
    >
      <div class="container">
        <!-- ========== Footer Top Section Start ========== -->
        <div class="pb-9 grid grid-cols-12 gap-6">
          <div
            class="md:col-span-12 col-span-12 xl:col-span-3 flex flex-col gap-y-6 wow animate__animated animate__fadeInUp"
            data-wow-delay=".2s"
          >
            <div>
              <a href="index.html">
                <img src="<?php echo e(current_theme_asset_url('assets/images/footer-logo.svg')); ?>" alt="logo" />
              </a>
            </div>
            <p class="text-primary-lighter text-base">
              <?php echo e(__('storefront::storefront.footer_tagline')); ?>

            </p>
            <div class="flex flex-wrap gap-x-4 gap-y-4">
              <a
                class="inline-flex items-center justify-center size-10 rounded-full bg-[rgba(145,158,171,0.16)]"
                href="#"
              >
                <i
                  class="hgi hgi-stroke hgi-facebook-01 text-2xl text-white"
                ></i>
              </a>
              <a
                class="inline-flex items-center justify-center size-10 rounded-full bg-[rgba(145,158,171,0.16)]"
                href="#"
                ><i
                  class="hgi hgi-stroke hgi-instagram text-2xl text-white"
                ></i>
              </a>
              <a
                class="inline-flex items-center justify-center size-10 rounded-full bg-[rgba(145,158,171,0.16)]"
                href="#"
                ><i
                  class="hgi hgi-stroke hgi-linkedin-01 text-2xl text-white"
                ></i>
              </a>
              <a
                class="inline-flex items-center justify-center size-10 rounded-full bg-[rgba(145,158,171,0.16)]"
                href="#"
                ><i
                  class="hgi hgi-stroke hgi-pinterest text-2xl text-white"
                ></i>
              </a>
              <a
                class="inline-flex items-center justify-center size-10 rounded-full bg-[rgba(145,158,171,0.16)]"
                href="#"
                ><i
                  class="hgi hgi-stroke hgi-behance-01 text-2xl text-white"
                ></i>
              </a>
            </div>
            <div class="flex flex-col gap-y-[15px]">
              <p class="text-base font-semibold text-primary-lighter">
                <?php echo e(__('storefront::storefront.download_our_app')); ?>

              </p>
              <div class="flex gap-x-2.5">
                <a href="#">
                  <img
                    src="<?php echo e(current_theme_asset_url('assets/images/google-play.png')); ?>"
                    alt="google-play"
                  />
                </a>
                <a href="#">
                  <img
                    src="<?php echo e(current_theme_asset_url('assets/images/apple-store.png')); ?>"
                    alt="apple-store"
                  />
                </a>
              </div>
            </div>
          </div>
          <div
            class="md:col-span-6 col-span-12 xl:col-span-2 wow animate__animated animate__fadeInUp"
            data-wow-delay=".3s"
          >
            <h5
              class="text-primary-lighter pb-6 border-b border-[rgba(145,158,171,0.24)]"
            >
              <?php echo e(__('storefront::storefront.about')); ?>

            </h5>
            <ul class="flex flex-col gap-y-1.5 pt-4">
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="./about.html"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.about_us')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.terms_conditions')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.careers')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.latest_news')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="./contact.html"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.contact_us')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.privacy_policy')); ?></a
                >
              </li>
            </ul>
          </div>
          <div
            class="md:col-span-6 col-span-12 xl:col-span-2 wow animate__animated animate__fadeInUp"
            data-wow-delay=".4s"
          >
            <h5
              class="text-primary-lighter pb-6 border-b border-[rgba(145,158,171,0.24)]"
            >
              <?php echo e(__('storefront::storefront.my_account')); ?>

            </h5>
            <ul class="flex flex-col gap-y-1.5 pt-4">
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.your_account')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.return_policies')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="./vendor-account.html"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.become_vendor')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="<?php echo e(auth()->check() ? route('account.wishlist.index') : '#'); ?>"
                  class="text-primary-lighter font-semibold hover:underline <?php echo e(auth()->check() ? '' : 'login-page-btn'); ?>"
                  ><?php echo e(__('storefront::storefront.wishlist')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.affiliate_program')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="./faq.html"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.faqs')); ?></a
                >
              </li>
            </ul>
          </div>
          <div
            class="md:col-span-6 col-span-12 xl:col-span-2 wow animate__animated animate__fadeInUp"
            data-wow-delay=".5s"
          >
            <h5
              class="text-primary-lighter pb-6 border-b border-[rgba(145,158,171,0.24)]"
            >
              <?php echo e(__('storefront::storefront.categories')); ?>

            </h5>
            <ul class="flex flex-col gap-y-1.5 pt-4">
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.healthcare')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.fashion')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.organic')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.beauty')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.groceries')); ?></a
                >
              </li>
              <li class="py-1.5 flex items-center gap-x-2">
                <span class="inline-flex items-center"
                  ><i
                    class="hgi hgi-stroke hgi-arrow-right-01 text-xl text-primary-lighter"
                  ></i>
                </span>
                <a
                  href="#"
                  class="text-primary-lighter font-semibold hover:underline"
                  ><?php echo e(__('storefront::storefront.fashion')); ?></a
                >
              </li>
            </ul>
          </div>
          <div
            class="md:col-span-6 col-span-12 xl:col-span-3 wow animate__animated animate__fadeInUp"
            data-wow-delay=".6s"
          >
            <h5
              class="text-primary-lighter pb-6 border-b border-[rgba(145,158,171,0.24)]"
            >
              <?php echo e(__('storefront::storefront.contact_information')); ?>

            </h5>
            <ul class="flex flex-col gap-y-1.5 py-4">
              <li class="flex items-center gap-x-3">
                <span
                  class="size-10 inline-flex items-center justify-center rounded-full bg-[rgba(145,158,171,0.16)]"
                  ><i
                    class="hgi hgi-stroke hgi-maps-global-01 text-2xl text-primary-lighter"
                  ></i>
                </span>
                <p class="text-primary-lighter font-semibold">
                  2715 Ash Dr. San Jose, South Dakota 83475
                </p>
              </li>
              <li class="flex items-center gap-x-3">
                <span
                  class="size-10 inline-flex items-center justify-center rounded-full bg-[rgba(145,158,171,0.16)]"
                  ><i
                    class="hgi hgi-stroke hgi-call text-2xl text-primary-lighter"
                  ></i>
                </span>
                <p class="text-primary-lighter font-semibold">
                  Call Us: (239) 555-0108
                </p>
              </li>
              <li class="flex items-center gap-x-3">
                <span
                  class="size-10 inline-flex items-center justify-center rounded-full bg-[rgba(145,158,171,0.16)]"
                  ><i
                    class="hgi hgi-stroke hgi-mail-02 text-2xl text-primary-lighter"
                  ></i>
                </span>
                <p class="text-primary-lighter font-semibold">
                  sara.cruz@example.com
                </p>
              </li>
              <li class="flex items-center gap-x-3">
                <span
                  class="size-10 inline-flex items-center justify-center rounded-full bg-[rgba(145,158,171,0.16)]"
                  ><i
                    class="hgi hgi-stroke hgi-printer text-2xl text-primary-lighter"
                  ></i>
                </span>
                <p class="text-primary-lighter font-semibold">
                  sara.cruz@example.com
                </p>
              </li>
            </ul>
            <div>
              <img
                src="<?php echo e(current_theme_asset_url('assets/images/payment-methods.png')); ?>"
                alt="payment-methods"
              />
            </div>
          </div>
        </div>
        <!-- ========== Footer Top Section End ========== -->

        <!-- ========== Footer Bottom Section Start ========== -->
        <div
          class="text-center text-white bg-[url('../images/bottom-border.png')] pt-[22px] bg-center pb-px bg-no-repeat wow animate__animated animate__fadeInUp"
          data-wow-delay=".2s"
        >
          <?php echo e(__('storefront::storefront.copyright')); ?>

        </div>
        <!-- ========== Footer Bottom Section End ========== -->
      </div>
    </footer>
    <!-- ========== Footer Section End ========== --><?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/footer.blade.php ENDPATH**/ ?>