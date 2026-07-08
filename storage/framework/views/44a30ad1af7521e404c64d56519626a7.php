<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
  <head>
    <!-- ========== Meta Tags ========== -->
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>" />

    <?php
        $store = function_exists('currentStore') ? currentStore() : null;
        $siteName = $store?->name ?? config('app.name', 'Laravel');
        $currentUrl = url()->current();
        $pageTitle = View::hasSection('title') ? View::yieldContent('title') : ($siteName . ' - Multipurpose eCommerce');
        $pageDescription = View::hasSection('meta_description') ? View::yieldContent('meta_description') : ($store?->name ?? config('app.description', ''));
        $pageImage = View::hasSection('og_image') ? View::yieldContent('og_image') : url('/favicon.ico');
        $locale = str_replace('_', '-', app()->getLocale());
    ?>

    <title><?php echo e($pageTitle); ?></title>
    <?php if($pageDescription): ?>
    <meta name="description" content="<?php echo e($pageDescription); ?>" />
    <?php endif; ?>
    <meta name="robots" content="<?php echo $__env->yieldContent('robots', 'index, follow'); ?>" />
    <link rel="canonical" href="<?php echo $__env->yieldContent('canonical', $currentUrl); ?>" />

    <?php
        $enabledLocales = config('localization.available_admin_languages', ['en', 'sr']);
        $currentLocale = app()->getLocale();
    ?>
    <?php $__currentLoopData = $enabledLocales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $altLocale): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if($altLocale !== $currentLocale): ?>
    <link rel="alternate" hreflang="<?php echo e(str_replace('_', '-', $altLocale)); ?>" href="<?php echo $__env->yieldContent('canonical_' . $altLocale, $currentUrl); ?>" />
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <link rel="alternate" hreflang="x-default" href="<?php echo e($currentUrl); ?>" />

    <meta property="og:type" content="<?php echo $__env->yieldContent('og_type', 'website'); ?>" />
    <meta property="og:url" content="<?php echo e($currentUrl); ?>" />
    <meta property="og:title" content="<?php echo e(View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle); ?>" />
    <?php if($pageDescription): ?>
    <meta property="og:description" content="<?php echo e($pageDescription); ?>" />
    <?php endif; ?>
    <meta property="og:image" content="<?php echo e($pageImage); ?>" />
    <?php if(View::hasSection('og_image_alt')): ?>
    <meta property="og:image:alt" content="<?php echo e(View::yieldContent('og_image_alt')); ?>" />
    <meta name="twitter:image:alt" content="<?php echo e(View::yieldContent('og_image_alt')); ?>" />
    <?php endif; ?>
    <meta property="og:site_name" content="<?php echo e($siteName); ?>" />
    <meta property="og:locale" content="<?php echo e($locale); ?>" />

    <?php echo $__env->yieldContent('schema'); ?>

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:url" content="<?php echo e($currentUrl); ?>" />
    <meta name="twitter:title" content="<?php echo e(View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle); ?>" />
    <?php if($pageDescription): ?>
    <meta name="twitter:description" content="<?php echo e($pageDescription); ?>" />
    <?php endif; ?>
    <meta name="twitter:image" content="<?php echo e($pageImage); ?>" />

    <!-- Preconnect za fontove (smanjuje LCP) -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />

    <!-- Preload glavni CSS -->
    <link rel="preload" href="<?php echo e(current_theme_asset_url('assets/css/style.min.css')); ?>" as="style" />

    <!-- ========== Favicon ========== -->
    <link
      rel="shortcut icon"
      href="<?php echo e(current_theme_asset_url('assets/images/favicon.png')); ?>"
      type="image/x-icon"
    />

    <!-- ========== Google Fonts ========== -->
    <link
      href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Urbanist:ital,wght@0,100..900;1,100..900&display=swap"
      rel="stylesheet"
    />

    <!-- ========== Huge Icons CSS (sve stranice) ========== -->
    <link
      rel="stylesheet"
      href="<?php echo e(current_theme_asset_url('assets/css/vendor/hugeicons/hgi-stroke-rounded.css')); ?>"
    />

    <?php $pageType = $pageType ?? 'default'; ?>
    <?php if(in_array($pageType, ['home'], true)): ?>
    <!-- ========== Home: Slick + Animate ========== -->
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/slick.min.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/animate.min.css')); ?>" />
    <?php elseif(in_array($pageType, ['category', 'search', 'brands', 'brand', 'blog', 'about', 'account'], true)): ?>
    <!-- ========== Listing: Slick + Nice Select + Animate + Nouislider ========== -->
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/slick.min.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/nice-select.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/nouislider.min.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/animate.min.css')); ?>" />
    <?php elseif($pageType === 'product'): ?>
    <!-- ========== Product: Slick + Nice Select + Animate + Magnific + Product details ========== -->
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/slick.min.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/nice-select.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/animate.min.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/vendor/magnific-popup.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/product-details.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/comments.css')); ?>" />
    <?php else: ?>
    <!-- ========== Cart / Blog / Default: bez vendor karousela i selecta ========== -->
    <?php endif; ?>

    <!-- ========== Custom CSS (zajednički layout + home 1, min) ========== -->
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/style.min.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/newsletter.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/product-toast.css')); ?>" />
    <link rel="stylesheet" href="<?php echo e(current_theme_asset_url('assets/css/top-progress-bar.css')); ?>" />
    <?php echo $__env->yieldPushContent('head'); ?>
    <?php echo $__env->yieldPushContent('styles'); ?>
  </head>
  <body>
    
    <script>
    (function(){
      function resolveUrl(url){ try{ return url ? new URL(url, location.href).href : ''; } catch(e){ return ''; } }
      function isBadScript(s){
        if(s.type==='application/ld+json') return false;
        if(!s.hasAttribute('src')) return false;
        var src=s.src||'';
        if(!src) return true;
        var abs=resolveUrl(src);
        return abs && abs===location.href;
      }
      function sweep(){ [].slice.call(document.getElementsByTagName('script')).forEach(function(s){ if(isBadScript(s)) s.remove(); }); }
      sweep();
      var mo=new MutationObserver(sweep);
      if(document.documentElement) mo.observe(document.documentElement,{childList:true,subtree:true});
    })();
    </script>
    <div id="product-toast-container" aria-live="polite" aria-atomic="true"></div>
    <?php echo $__env->make('theme::partials.session-flash-toast', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <script>
      window.STOREFRONT_LOCALE = <?php echo e(json_encode(app()->getLocale())); ?>;
      window.PRODUCT_TOAST_LABELS = {
        view_cart: <?php echo e(json_encode(__('storefront::storefront.toast_view_cart'))); ?>,
        view_wishlist: <?php echo e(json_encode(__('storefront::storefront.toast_view_wishlist'))); ?>,
        filter_error: <?php echo e(json_encode(__('catalog::catalog.filter_load_error'))); ?>

      };
    </script>
    <?php echo $__env->make('theme::partials.overlay', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('theme::partials.scroll-to-top-btn', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('theme::partials.sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('theme::partials.cart-sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('theme::partials.wishlist-sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.register-sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.login-sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.forgot-password', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.reset-password-sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.otp-verification-sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.quick-view-sidebar', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.size-variations', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.header', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <div id="top-progress-bar" role="progressbar" aria-hidden="true" aria-label="<?php echo e(__('storefront::storefront.loading')); ?>" style="position:fixed;top:0;left:0;height:4px;width:0;background:#ffc107;z-index:2147483647;pointer-events:none;transition:width .15s ease-out;"></div>

    <?php if(($pageType ?? 'default') === 'home'): ?>
    <?php echo $__env->make('theme::partials.hero-section-home', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php endif; ?>

    <?php echo $__env->yieldContent('content'); ?>

    <?php echo $__env->make('theme::partials.newsletter', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    <?php echo $__env->make('theme::partials.footer', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <?php echo $__env->make('theme::partials.footer-bottom-navs', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>

    <!-- ========== JS po stranici (pageType: <?php echo e($pageType ?? 'default'); ?>) – jQuery bez defer da učitava prvi ========== -->
    <?php
        $jqueryUrl = current_theme_asset_url('assets/js/vendor/jquery-3.7.1.min.js') . '?v=3';
    ?>
    <script src="<?php echo e($jqueryUrl); ?>"></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/header-search.js')); ?>?v=2" defer></script>
    <?php if(in_array($pageType ?? 'default', ['home'], true)): ?>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/slick.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/jquery.countdown.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/jquery.counterup-2.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/wow.min.js')); ?>" defer></script>
    <?php elseif(in_array($pageType ?? 'default', ['category', 'search', 'brands', 'brand', 'blog', 'about', 'account'], true)): ?>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/slick.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/jquery.nice-select.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/nouislider.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/wow.min.js')); ?>" defer></script>
    <?php if(($pageType ?? 'default') === 'category'): ?>
    
    <script src="<?php echo e(current_theme_asset_url('assets/js/filter-url-utils.js')); ?>?v=2"></script>
    
    <script src="<?php echo e(current_theme_asset_url('assets/js/category-ajax.js')); ?>?v=8" defer></script>
    <?php endif; ?>
    <?php elseif(($pageType ?? 'default') === 'product'): ?>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/slick.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/jquery.nice-select.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/jquery.magnific-popup.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/nouislider.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/vendor/wow.min.js')); ?>" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/product.js')); ?>?v=1" defer></script>
    <?php else: ?>
    
    <?php endif; ?>
    <script src="<?php echo e(current_theme_asset_url('assets/js/product-card-actions.js')); ?>?v=1" defer></script>
    <script src="<?php echo e(current_theme_asset_url('assets/js/main.js')); ?>?v=3" defer></script>
    <?php echo $__env->yieldPushContent('scripts'); ?>
  </body>
</html>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/layouts/app.blade.php ENDPATH**/ ?>