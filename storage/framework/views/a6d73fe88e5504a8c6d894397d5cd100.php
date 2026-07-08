<!-- forgot password -->
<div data-state="close" class="forgot-password-page-sidebar fixed xl:top-[30px] xl:right-[22px] right-0 top-0 xl:h-[calc(100vh-52px)] h-full z-99 max-w-[600px] w-full bg-white xl:rounded-2xl rounded-none transition-all duration-250 ease-[cubic-bezier(0.645,0.045,0.355,1)] data-[state=open]:translate-x-0 data-[state=open]:opacity-100 data-[state=open]:visible data-[state=close]:translate-x-[200px] data-[state=close]:opacity-0 data-[state=close]:invisible">
      <div class="forgot-password-page-sidebar-header px-6 pt-6 pb-4 border-b border-gray-300 relative">
        <div class="text-lg font-semibold text-light-primary-text"><?php echo e(__('storefront::storefront.forgot_password_title')); ?></div>
        <button data-close-sidebar=".forgot-password-page-sidebar" class="close-sidebar-btn absolute top-1/2 right-6 -translate-y-1/2 cursor-pointer inline-flex items-center justify-center size-9 rounded-full bg-[rgba(145,158,171,0.08)]">
          <i class="hgi hgi-stroke hgi-multiplication-sign text-xl leading-5 text-light-primary-text"></i>
        </button>
      </div>
      <div class="forgot-password-page-sidebar-content p-10 flex flex-col gap-y-10 overflow-y-auto max-h-[calc(100%-70px)]">
        <div class="image-wrapper mx-auto">
          <img src="<?php echo e(current_theme_asset_url('assets/images/authentication/forgot-password-illustration.png')); ?>" alt="forgot-password" loading="lazy">
        </div>
        <div class="forgot-password-form">
          <form id="forgot-password-sidebar-form" class="flex flex-col gap-y-6" action="<?php echo e(route('password.email')); ?>" method="POST">
            <?php echo csrf_field(); ?>
            <div class="forgot-password-sidebar-errors hidden mb-4 flex items-center gap-x-3 rounded-2xl border border-red-300 bg-red-50 px-5 py-4 text-base font-medium shadow-sm">
              <span class="forgot-password-sidebar-errors-text text-red-800"></span>
            </div>
            <div class="forgot-password-sidebar-success hidden mb-4 flex items-center gap-x-3 rounded-2xl border border-gray-300 bg-[rgba(0,171,85,0.08)] px-5 py-4 text-base font-medium text-light-primary-text shadow-sm">
              <span class="flex size-10 flex-shrink-0 items-center justify-center rounded-full bg-primary-lighter">
                <i class="hgi hgi-stroke hgi-tick-02 text-xl leading-6 text-primary"></i>
              </span>
              <span class="forgot-password-sidebar-success-text"></span>
            </div>
            <div class="relative w-full">
              <input type="email" name="email" id="forgot-password-email" value="<?php echo e(old('email')); ?>" required class="peer form-control input-group medium rounded-[80px] px-3.5 placeholder-transparent focus:placeholder-transparent focus:outline-none border border-gray-300 w-full" placeholder="<?php echo e(__('storefront::storefront.email')); ?>">

              <label for="forgot-password-email" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-placeholder-shown:text-[16px] peer-placeholder-shown:top-1/2 peer-focus:text-[12px] peer-focus:top-0 peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 bg-white peer-focus:px-1 peer-[:not(:placeholder-shown)]:px-1">
                <?php echo e(__('storefront::storefront.email')); ?>

              </label>
            </div>
            <div>
              <button type="submit" class="btn btn-primary btn-large rounded-[80px] w-full" data-loading-text="<?php echo e(__('storefront::storefront.loading')); ?>">
                <?php echo e(__('storefront::storefront.reset_password')); ?>

              </button>
            </div>
          </form>
        </div>
        <div class="back-to-login-section">
          <a class="text-primary login-page-btn font-semibold leading-[26px]" href="#"><?php echo e(__('storefront::storefront.back_to_login')); ?></a>
        </div>
      </div>
    </div>
<!-- end forgot password --><?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/forgot-password.blade.php ENDPATH**/ ?>