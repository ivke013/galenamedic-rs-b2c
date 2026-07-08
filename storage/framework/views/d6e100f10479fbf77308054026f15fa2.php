
<?php
    $store = $store ?? (function_exists('currentStore') ? currentStore() : null);
    $productPath = method_exists($product, 'getStorefrontPath') ? $product->getStorefrontPath($store?->id) : null;
    $productUrl = $productPath ? url('/' . $productPath) : url('/product/' . ($product->getSlug() ?: $product->id));
    $hasDiscount = $product->special_price && (float)$product->special_price < (float)$product->price;
    $displayPrice = $hasDiscount ? $product->special_price : $product->price;
    $oldPrice = $hasDiscount ? $product->price : null;
    $discountPct = $hasDiscount && $product->price > 0 ? round((1 - (float)$product->special_price / (float)$product->price) * 100) : 0;
    $canAddDirect = method_exists($product, 'isSimple') ? $product->isSimple() : (($product->type ?? '') === 'simple');
    $isNew = $product->created_at && $product->created_at->diffInDays(now(), false) <= 30;
    $badgeLabel = $hasDiscount ? __('catalog::catalog.badge_akcija') : ($isNew ? __('catalog::catalog.badge_novo') : ($product->is_bestseller ?? false ? __('catalog::catalog.badge_najprodavanije') : null));
    $gridColClass = $gridColClass ?? 'col-span-12 md:col-span-6 lg:col-span-4';
?>
<div class="<?php echo e($gridColClass); ?> flex flex-col category-grid-cell">
    <div class="border border-gray-300 rounded-2xl product-card-1 p-4 group flex-1 grid grid-rows-[auto_1fr] category-product-card">
        <div class="product-image-container relative shrink-0 min-h-0">
            <?php echo $__env->make('catalog::storefront.product-editor.card-edit-btn', [
                'product' => $product,
                'canEditProducts' => $canEditProducts ?? false,
            ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <?php echo $__env->make('catalog::storefront.partials.product-seo-card-badge', [
                'product' => $product,
                'productSeoSummaries' => $productSeoSummaries ?? [],
            ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
            <div class="product-image aspect-square rounded-xl bg-[#F4F3F5] mb-4 overflow-hidden">
                <a href="<?php echo e($productUrl); ?>" class="block w-full h-full">
                    <?php if($product->getImageUrl()): ?>
                    <img src="<?php echo e($product->getImageUrl()); ?>" alt="<?php echo e($product->getName()); ?>" class="w-full h-full object-contain object-center group-hover:scale-110 transition-all transform group-hover:-rotate-3 ease-in-out duration-300">
                    <?php else: ?>
                    <div class="w-full h-full flex items-center justify-center text-light-disabled-text">
                        <i class="hgi hgi-stroke hgi-image text-5xl"></i>
                    </div>
                    <?php endif; ?>
                </a>
            </div>
            <?php if($badgeLabel): ?>
            <span class="product-type-badge absolute top-[11px] left-0 bg-primary text-white font-medium text-sm leading-[22px] px-2 rounded-r z-10"><?php echo e($badgeLabel); ?></span>
            <?php endif; ?>
            <?php if($hasDiscount && $discountPct > 0): ?>
            <span class="product-discount-badge absolute top-[11px] <?php echo e($badgeLabel ? 'left-20' : 'left-0'); ?> bg-error text-warning-lighter font-medium text-sm leading-[22px] px-1 after:absolute after:top-0 after:left-full after:z-10 after:w-1 after:h-full after:bg-[url('../images/discount-shape.png')] after:bg-contain"><?php echo e($discountPct); ?>% OFF</span>
            <?php endif; ?>
            <?php if($product->brand && $product->brand->getFirstMediaUrl('logo')): ?>
            <div class="absolute top-[11px] right-0 w-16 h-16 flex items-center justify-center bg-white/95 rounded-lg p-1.5 shadow-sm">
                <img src="<?php echo e($product->brand->getFirstMediaUrl('logo')); ?>" alt="<?php echo e($product->brand->getName()); ?>" class="max-w-full max-h-full object-contain">
            </div>
            <?php endif; ?>
            <div class="product-btn-actions absolute bottom-0 right-0 left-0 flex justify-center z-9 transition-all duration-300 ease-in-out opacity-0 group-hover:opacity-100 group-hover:bottom-3">
                <ul class="flex items-center gap-x-px">
                    <li>
                        <?php if(auth()->guard()->check()): ?>
                        <form action="<?php echo e(route('account.wishlist.store')); ?>" method="post" class="inline js-add-to-wishlist-card">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                            <button type="submit" aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>" class="product-btn-action-item cursor-pointer relative size-11 bg-white inline-flex items-center justify-center rounded-tl-sm rounded-bl-sm before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5 js-product-card-action-btn">
                                <i class="hgi hgi-stroke hgi-favourite text-2xl leading-6 text-light-secondary-text"></i>
                            </button>
                        </form>
                        <?php else: ?>
                        <a aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>" class="product-btn-action-item cursor-pointer relative size-11 bg-white inline-flex items-center justify-center rounded-tl-sm rounded-bl-sm before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" href="<?php echo e(route('login')); ?>">
                            <i class="hgi hgi-stroke hgi-favourite text-2xl leading-6 text-light-secondary-text"></i>
                        </a>
                        <?php endif; ?>
                    </li>
                    <li>
                        <?php if($canAddDirect): ?>
                        <form action="<?php echo e(route('cart.store')); ?>" method="post" class="inline js-add-to-cart-card">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="price" value="<?php echo e((float)$displayPrice); ?>">
                            <button type="submit" aria-label="<?php echo e(__('catalog::catalog.add_to_cart')); ?>" class="product-btn-action-item cursor-pointer relative size-11 bg-white inline-flex items-center justify-center rounded-tr-sm rounded-br-sm before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5 js-product-card-action-btn">
                                <i class="hgi hgi-stroke hgi-shopping-cart-02 text-2xl leading-6 text-light-primary-text"></i>
                            </button>
                        </form>
                        <?php else: ?>
                        <a aria-label="<?php echo e(__('catalog::catalog.add_to_cart')); ?>" class="product-btn-action-item cursor-pointer relative size-11 bg-white inline-flex items-center justify-center rounded-tr-sm rounded-br-sm before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" href="<?php echo e($productUrl); ?>">
                            <i class="hgi hgi-stroke hgi-shopping-cart-02 text-2xl leading-6 text-light-primary-text"></i>
                        </a>
                        <?php endif; ?>
                    </li>
                </ul>
            </div>
        </div>

        <div class="product-content flex flex-col min-h-0 overflow-visible">
            <div class="text-base leading-6 font-semibold font-dm-sans mb-4">
                <a href="<?php echo e($productUrl); ?>" class="text-light-primary-text hover:text-primary transition-colors line-clamp-2"><?php echo e($product->getName()); ?></a>
            </div>
            <div class="price-section flex items-center gap-x-3 mb-2 shrink-0">
                <span class="current-price text-base font-semibold text-light-primary-text"><?php echo e(number_format((float)$displayPrice, 2)); ?> <?php echo e($store?->currency ?? 'RSD'); ?></span>
                <?php if($oldPrice): ?>
                <span class="old-price text-sm leading-[22px] font-normal text-light-disabled-text line-through"><?php echo e(number_format((float)$oldPrice, 2)); ?></span>
                <span class="discount-percentage text-sm leading-[22px] font-semibold text-error"><?php echo e($discountPct); ?>% OFF</span>
                <?php endif; ?>
            </div>
            <div class="flex-1 min-h-[1px]"></div>
            <div class="btn-section flex items-center gap-x-4 shrink-0">
                <?php if(auth()->guard()->check()): ?>
                <form action="<?php echo e(route('account.wishlist.store')); ?>" method="post" class="inline js-add-to-wishlist-card">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                    <button type="submit" class="relative size-11 flex flex-none items-center justify-center rounded-full bg-gray-100 hover:bg-gray-200 border border-gray-300 cursor-pointer js-product-card-action-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>">
                        <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                    </button>
                </form>
                <?php else: ?>
                <a href="<?php echo e(route('login')); ?>" class="relative size-11 flex flex-none items-center justify-center rounded-full bg-gray-100 hover:bg-gray-200 border border-gray-300 cursor-pointer before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>">
                    <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                </a>
                <?php endif; ?>
                <?php if($canAddDirect): ?>
                <form action="<?php echo e(route('cart.store')); ?>" method="post" class="inline flex-1 js-add-to-cart-card">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="price" value="<?php echo e((float)$displayPrice); ?>">
                    <button type="submit" class="relative btn btn-primary rounded-full font-semibold text-sm leading-6 px-6.5 py-2 w-full inline-flex items-center justify-center gap-2 cursor-pointer js-product-card-action-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('catalog::catalog.add_to_cart')); ?>">
                        <i class="hgi hgi-stroke hgi-shopping-cart-02 text-xl text-white"></i>
                        <span><?php echo e(__('catalog::catalog.add_to_cart')); ?></span>
                    </button>
                </form>
                <?php else: ?>
                <a href="<?php echo e($productUrl); ?>" class="relative btn btn-primary rounded-full font-semibold text-sm leading-6 px-6.5 py-2 flex-1 inline-flex items-center justify-center gap-2 before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('catalog::catalog.add_to_cart')); ?>">
                    <i class="hgi hgi-stroke hgi-shopping-cart-02 text-xl text-white"></i>
                    <span><?php echo e(__('catalog::catalog.add_to_cart')); ?></span>
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/category-product-card.blade.php ENDPATH**/ ?>