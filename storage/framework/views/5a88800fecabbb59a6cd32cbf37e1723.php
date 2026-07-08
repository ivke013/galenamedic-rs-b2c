<?php
    $productPath = method_exists($product, 'getStorefrontPath') ? $product->getStorefrontPath($store?->id) : null;
    $productUrl = $productPath ? url('/' . $productPath) : url('/product/' . ($product->getSlug() ?: $product->id));
    $hasDiscount = $product->special_price && (float)$product->special_price < (float)$product->price;
    $displayPrice = $hasDiscount ? $product->special_price : $product->price;
    $oldPrice = $hasDiscount ? $product->price : null;
?>
<article class="header-search-card group flex gap-x-3 p-3 rounded-lg">
    <a href="<?php echo e($productUrl); ?>" class="cart-product-item-image w-16 h-16 flex-shrink-0 rounded-lg bg-white overflow-hidden shadow-sm">
        <?php if($product->getImageUrl()): ?>
            <img src="<?php echo e($product->getImageUrl()); ?>" alt="<?php echo e($product->getName()); ?>" class="w-full h-full object-cover group-hover:opacity-95 transition-opacity" loading="lazy">
        <?php else: ?>
            <div class="w-full h-full flex items-center justify-center text-gray-400">
                <i class="hgi hgi-stroke hgi-image text-2xl"></i>
            </div>
        <?php endif; ?>
    </a>
    <div class="cart-product-item-content flex flex-col gap-y-1 flex-1 min-w-0">
        <h3 class="text-sm font-semibold text-light-primary-text leading-snug min-w-0">
            <a href="<?php echo e($productUrl); ?>" class="hover:text-primary transition-colors line-clamp-2"><?php echo e($product->getName()); ?></a>
        </h3>
        <div class="flex items-center justify-between gap-2 mt-0.5">
            <div class="price-section flex items-center gap-x-1.5 flex-wrap">
                <span class="current-price text-sm font-semibold text-primary"><?php echo e(number_format((float)$displayPrice, 2)); ?> <?php echo e($store?->currency ?? 'RSD'); ?></span>
                <?php if($oldPrice): ?>
                    <span class="old-price text-xs text-light-disabled-text line-through"><?php echo e(number_format((float)$oldPrice, 2)); ?></span>
                <?php endif; ?>
            </div>
            <?php if(auth()->guard()->check()): ?>
            <form action="<?php echo e(route('account.wishlist.store')); ?>" method="post" class="inline js-add-to-wishlist-card flex-shrink-0">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                <button type="submit" class="size-8 flex items-center justify-center rounded-full border border-gray-200 bg-white hover:bg-gray-50 text-light-secondary-text hover:text-primary transition-colors cursor-pointer js-product-card-action-btn" aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>">
                    <i class="hgi hgi-stroke hgi-favourite text-lg"></i>
                </button>
            </form>
            <?php else: ?>
            <a href="<?php echo e(route('login')); ?>" class="size-8 flex items-center justify-center rounded-full border border-gray-200 bg-white hover:bg-gray-50 text-light-secondary-text hover:text-primary transition-colors flex-shrink-0" aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>">
                <i class="hgi hgi-stroke hgi-favourite text-lg"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
</article>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/_header-search-product-card.blade.php ENDPATH**/ ?>