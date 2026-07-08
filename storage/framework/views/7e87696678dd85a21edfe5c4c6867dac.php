<!DOCTYPE html>
<html lang="<?php echo e(str_replace('_', '-', app()->getLocale())); ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <meta name="format-detection" content="telephone=no">

    <?php
        $store = function_exists('currentStore') ? currentStore() : null;
        $siteName = $store?->name ?? config('app.name', 'Laravel');
        $siteUrl = url('/');
        $currentUrl = url()->current();
        $pageTitle = View::hasSection('title') ? View::yieldContent('title') : $siteName;
        $pageDescription = View::hasSection('meta_description') ? View::yieldContent('meta_description') : ($store?->name ?? config('app.description', ''));
        $pageImage = View::hasSection('og_image') ? View::yieldContent('og_image') : url('/favicon.ico');
        $locale = str_replace('_', '-', app()->getLocale());
    ?>

    <!-- Primary Meta Tags -->
    <title><?php echo e($pageTitle); ?></title>
    <meta name="title" content="<?php echo e($pageTitle); ?>">
    <?php if($pageDescription): ?>
    <meta name="description" content="<?php echo e($pageDescription); ?>">
    <?php endif; ?>
    <meta name="author" content="<?php echo e($siteName); ?>">
    <meta name="robots" content="<?php echo $__env->yieldContent('robots', 'index, follow'); ?>">
    <link rel="canonical" href="<?php echo $__env->yieldContent('canonical', $currentUrl); ?>">
    
    <!-- Alternate Languages (hreflang) -->
    <?php
        $enabledLocales = config('localization.available_admin_languages', ['en', 'sr']);
        $currentLocale = app()->getLocale();
    ?>
    <?php $__currentLoopData = $enabledLocales; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $altLocale): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php if($altLocale !== $currentLocale): ?>
        <link rel="alternate" hreflang="<?php echo e(str_replace('_', '-', $altLocale)); ?>" href="<?php echo $__env->yieldContent('canonical_' . $altLocale, $currentUrl); ?>">
        <?php endif; ?>
    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    <link rel="alternate" hreflang="x-default" href="<?php echo e($currentUrl); ?>">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="<?php echo $__env->yieldContent('og_type', 'website'); ?>">
    <meta property="og:url" content="<?php echo e($currentUrl); ?>">
    <meta property="og:title" content="<?php echo e(View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle); ?>">
    <?php if($pageDescription): ?>
    <meta property="og:description" content="<?php echo e($pageDescription); ?>">
    <?php endif; ?>
    <meta property="og:image" content="<?php echo e($pageImage); ?>">
    <?php if(View::hasSection('og_image_alt')): ?>
    <meta property="og:image:alt" content="<?php echo e(View::yieldContent('og_image_alt')); ?>">
    <meta name="twitter:image:alt" content="<?php echo e(View::yieldContent('og_image_alt')); ?>">
    <?php endif; ?>
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:site_name" content="<?php echo e($siteName); ?>">
    <meta property="og:locale" content="<?php echo e($locale); ?>">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="<?php echo e($currentUrl); ?>">
    <meta name="twitter:title" content="<?php echo e(View::hasSection('meta_title') ? View::yieldContent('meta_title') : $pageTitle); ?>">
    <?php if($pageDescription): ?>
    <meta name="twitter:description" content="<?php echo e($pageDescription); ?>">
    <?php endif; ?>
    <meta name="twitter:image" content="<?php echo e($pageImage); ?>">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo e(url('/favicon.ico')); ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?php echo e(url('/favicon.ico')); ?>">
    
    <!-- Theme Color -->
    <meta name="theme-color" content="#ffffff">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="<?php echo e($siteName); ?>">

    <!-- Fonts - local (no external requests) -->
    <link rel="stylesheet" href="<?php echo e(asset('fonts/figtree/figtree.css')); ?>">

    <!-- Styles -->
    <?php
        $themeBase = function_exists('themes_path') ? themes_path('storefront/storefront-clasic/assets') : base_path('themes/storefront/storefront-clasic/assets');
    ?>
    <?php echo app('Illuminate\Foundation\Vite')(['resources/css/app.css', 'resources/js/app.js']); ?>
    <?php if(file_exists($themeBase . '/css/app.css')): ?>
    <style><?php echo file_get_contents($themeBase . '/css/app.css'); ?></style>
    <?php else: ?>
    <link rel="stylesheet" href="<?php echo e(theme_url('css/app.css')); ?>">
    <?php endif; ?>
    <?php if(file_exists($themeBase . '/css/mega-menu.css')): ?>
    <style><?php echo file_get_contents($themeBase . '/css/mega-menu.css'); ?></style>
    <?php else: ?>
    <link rel="stylesheet" href="<?php echo e(theme_url('css/mega-menu.css')); ?>">
    <?php endif; ?>
    <?php if(!empty($storefrontCustomCss ?? '')): ?>
    <style><?php echo $storefrontCustomCss; ?></style>
    <?php endif; ?>
    
    <!-- Structured Data (JSON-LD) -->
    <?php if($store): ?>
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "Store",
        "name": "<?php echo e($store->name); ?>",
        "url": "<?php echo e($siteUrl); ?>",
        <?php if($store->email): ?>
        "email": "<?php echo e($store->email); ?>",
        <?php endif; ?>
        <?php if($store->phone): ?>
        "telephone": "<?php echo e($store->phone); ?>",
        <?php endif; ?>
        <?php if($store->address || $store->city): ?>
        "address": {
            "@type": "PostalAddress",
            <?php if($store->address): ?>
            "streetAddress": "<?php echo e($store->address); ?>",
            <?php endif; ?>
            <?php if($store->city): ?>
            "addressLocality": "<?php echo e($store->city); ?>",
            <?php endif; ?>
            <?php if($store->zip_code): ?>
            "postalCode": "<?php echo e($store->zip_code); ?>",
            <?php endif; ?>
            <?php if($store->country): ?>
            "addressCountry": "<?php echo e($store->country); ?>"
            <?php endif; ?>
        },
        <?php endif; ?>
        "priceRange": "$$"
    }
    </script>
    <?php endif; ?>
    
    <?php echo $__env->yieldPushContent('head'); ?>
</head>
<body class="font-sans antialiased">
    <div class="min-h-screen bg-gray-50 overflow-visible">
        
        <div class="w-full bg-[#1e3a5f] text-white text-sm py-2">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-wrap justify-between items-center gap-2">
                <div class="flex items-center gap-4">
                    <a href="#" class="hover:text-white/90"><?php echo e(__('storefront::storefront.help_contact')); ?></a>
                    <?php if($store && $store->phone): ?>
                    <span><?php echo e($store->phone); ?></span>
                    <?php else: ?>
                    <span>+44 (0)20 3769 2102</span>
                    <?php endif; ?>
                </div>
                <div class="hidden sm:block">
                    <span><?php echo e(__('storefront::storefront.discount_banner')); ?></span>
                    <svg class="w-4 h-4 inline-block ml-1 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
                <div class="flex items-center gap-2">
                    <a href="<?php echo e(url('/')); ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-[#3b5998]/80 hover:bg-[#3b5998] text-white text-sm font-medium">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <?php echo e(__('storefront::storefront.reorder')); ?>

                    </a>
                    <a href="<?php echo e(route('checkout.index')); ?>" class="inline-flex items-center gap-1 px-3 py-1.5 rounded bg-[#3b5998]/80 hover:bg-[#3b5998] text-white text-sm font-medium">
                        <?php echo e(__('storefront::storefront.go_to_checkout')); ?>

                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        </div>

        
        <header class="w-full bg-white shadow-sm overflow-visible relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex flex-col lg:flex-row justify-between items-center gap-4 py-4 lg:py-5">
                    <div class="flex-shrink-0 order-1 lg:order-1">
                        <a href="<?php echo e(url('/')); ?>">
                            <h1 class="text-xl font-bold"><span class="text-gray-900">Galena</span><span class="text-teal-600">Medic</span></h1>
                        </a>
                    </div>
                    <div class="w-full lg:flex-1 lg:max-w-xl order-3 lg:order-2 flex justify-center">
                        <form action="<?php echo e(route('storefront.search.index')); ?>" method="get" class="w-full max-w-md flex rounded-lg border border-gray-300 focus-within:ring-2 focus-within:ring-teal-500 focus-within:border-teal-500 bg-white overflow-hidden">
                            <button type="submit" class="bg-[#1e3a5f] text-white px-4 py-2 flex-shrink-0" aria-label="<?php echo e(__('storefront::storefront.search')); ?>">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                            </button>
                            <input type="search" name="q" value="<?php echo e(request('q')); ?>" placeholder="<?php echo e(__('storefront::storefront.search_placeholder')); ?>" class="flex-1 min-w-0 px-4 py-2 text-sm border-0 focus:ring-0">
                        </form>
                    </div>
                    <div class="flex items-center gap-6 order-2 lg:order-3">
                        <?php if(auth()->guard()->check()): ?>
                        <a href="<?php echo e(route('account.index')); ?>" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <?php echo e(__('orders::orders.my_account')); ?>

                        </a>
                        <a href="<?php echo e(url('/brendovi')); ?>" class="hidden sm:inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            <?php echo e(__('storefront::storefront.my_lists')); ?>

                        </a>
                        <?php else: ?>
                        <a href="<?php echo e(route('login')); ?>" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            <?php echo e(__('storefront::storefront.login')); ?>

                        </a>
                        <a href="<?php echo e(route('register')); ?>" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <?php echo e(__('storefront::storefront.register')); ?>

                        </a>
                        <?php endif; ?>
                        <a href="<?php echo e(route('cart.index')); ?>" class="inline-flex items-center gap-2 text-gray-700 hover:text-gray-900 font-medium">
                            <span class="relative inline-flex">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <?php if(($cartItemCount ?? 0) > 0): ?>
                                    <span class="absolute -top-2 -right-2 min-w-[1.25rem] h-5 px-1 flex items-center justify-center text-xs font-bold text-white bg-teal-500 rounded-full"><?php echo e($cartItemCount > 99 ? '99+' : $cartItemCount); ?></span>
                                <?php endif; ?>
                            </span>
                            <?php echo e(__('storefront::storefront.shopping_cart')); ?>

                        </a>
                    </div>
                </div>
            </div>
        </header>

        
        <nav class="w-full bg-white border-t border-gray-100 overflow-visible relative">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-center justify-center lg:justify-start py-3 overflow-visible">
                    <?php echo $__env->make('partials.menu', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <main>
            <?php echo $__env->yieldContent('content'); ?>
        </main>

        <?php echo $__env->make('partials.footer', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
    </div>

    <?php if(file_exists($themeBase . '/js/functions.js')): ?>
    <script><?php echo file_get_contents($themeBase . '/js/functions.js'); ?></script>
    <?php else: ?>
    <script src="<?php echo e(theme_url('js/functions.js')); ?>"></script>
    <?php endif; ?>
    <?php if(file_exists($themeBase . '/js/mega-menu.js')): ?>
    <script><?php echo file_get_contents($themeBase . '/js/mega-menu.js'); ?></script>
    <?php else: ?>
    <script src="<?php echo e(theme_url('js/mega-menu.js')); ?>"></script>
    <?php endif; ?>
    <?php if(!empty($storefrontCustomJs ?? '')): ?>
    <script>
    (function(){
        var __customJs = <?php echo json_encode($storefrontCustomJs ?? ''); ?>;
        var el = document.createElement('script');
        el.textContent = __customJs;
        document.currentScript.parentNode.appendChild(el);
    })();
    </script>
    <?php endif; ?>
    <?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH D:\Radni\B2C-main\themes\storefront\storefront-clasic\views/layouts/app.blade.php ENDPATH**/ ?>