<!-- ========== Subscribe Section Start ========== -->
<section
  class="newsletter-subscribe-section px-4 md:px-0 max-w-[932px] mx-auto text-center lg:pt-12 pt-16 lg:pb-6 pb-[70px] -mb-[100px] relative z-10 bg-white shadow-light-z-24"
>
  <h3 class="mb-4 font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">
    <?php echo e(__('storefront::storefront.newsletter_title')); ?>

  </h3>
  <p class="mb-6 text-light-secondary-text text-base">
    <?php echo e(__('storefront::storefront.newsletter_subtitle')); ?>

  </p>
  <form action="#" method="post" class="newsletter-form input-group medium w-full md:max-w-[420px] mx-auto pl-4 py-1.5 pr-2.5 rounded-[100px]">
    <?php echo csrf_field(); ?>
    <div class="input-group-addon inline-flex items-center" data-align="inline-start">
      <i class="hgi hgi-stroke hgi-mail-02 text-2xl text-light-primary-text"></i>
    </div>
    <input
      type="email"
      name="email"
      id="newsletter-email"
      class="peer form-control w-full bg-transparent border-0 outline-none py-2 text-light-primary-text placeholder:text-light-disabled-text"
      placeholder="<?php echo e(__('storefront::storefront.newsletter_placeholder')); ?>"
      required
    />
    <div class="input-group-addon" data-align="inline-end">
      <button type="submit" class="btn btn-primary btn-medium rounded-3xl">
        <?php echo e(__('storefront::storefront.newsletter_subscribe')); ?>

      </button>
    </div>
  </form>
</section>
<!-- ========== Subscribe Section End ========== -->
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/newsletter.blade.php ENDPATH**/ ?>