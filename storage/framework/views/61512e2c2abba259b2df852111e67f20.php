
<?php
    $store = $store ?? (function_exists('currentStore') ? currentStore() : null);
    $productColumns = (int) ($productColumns ?? 4);
    $productColumns = max(2, min(6, $productColumns));
    $viewMode = $viewMode ?? 'grid';
    $gridColClass = match ($productColumns) {
        2 => 'col-span-12 md:col-span-6',
        3 => 'col-span-12 md:col-span-6 lg:col-span-4',
        4 => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3',
        5, 6 => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3 2xl:col-span-2',
        default => 'col-span-12 md:col-span-6 lg:col-span-4 xl:col-span-3',
    };
    $cleanQueryForView = function_exists('clean_filter_query') ? clean_filter_query(request()->query(), []) : request()->query();
?>


<div class="flex items-center justify-between pb-12">
    <div class="flex items-center gap-x-4 shrink-0 justify-start">
        <div class="flex items-center gap-x-4">
            <a href="<?php echo e(request()->url()); ?>" data-view="list" data-query="<?php echo e(json_encode($cleanQueryForView)); ?>" class="w-10 h-10 rounded-full inline-flex items-center justify-center <?php echo e($viewMode === 'list' ? 'btn-primary' : 'border border-gray-300 bg-white hover:bg-gray-50'); ?> transition-colors js-category-link" aria-label="<?php echo e(__('catalog::catalog.list_view') ?: 'List view'); ?>" title="<?php echo e(__('catalog::catalog.list_view') ?: 'List view'); ?>">
                <i class="hgi hgi-stroke hgi-left-to-right-list-bullet text-2xl leading-6 <?php echo e($viewMode === 'list' ? 'text-white' : 'text-light-primary-text'); ?>"></i>
            </a>
            <a href="<?php echo e(request()->url()); ?>" data-view="grid" data-query="<?php echo e(json_encode($cleanQueryForView)); ?>" class="w-10 h-10 rounded-full inline-flex items-center justify-center <?php echo e($viewMode === 'grid' ? 'btn-primary' : 'border border-gray-300 bg-white hover:bg-gray-50'); ?> transition-colors js-category-link" aria-label="<?php echo e(__('catalog::catalog.grid_view') ?: 'Grid view'); ?>" title="<?php echo e(__('catalog::catalog.grid_view') ?: 'Grid view'); ?>">
                <span class="inline-flex items-center justify-center">
                    <i class="hgi hgi-stroke hgi-more-01 text-2xl leading-6 <?php echo e($viewMode === 'grid' ? 'text-white' : 'text-light-primary-text'); ?>"></i>
                </span>
            </a>
        </div>
        <?php if(isset($products) && $products->isNotEmpty() && method_exists($products, 'total')): ?>
        <div class="lg:flex hidden">
            <p class="text-light-secondary-text">
                <?php echo e(__('catalog::catalog.showing') ?: 'Showing'); ?> <?php echo e($products->firstItem()); ?>-<?php echo e($products->lastItem()); ?> <?php echo e(__('catalog::catalog.of') ?: 'of'); ?> <?php echo e($products->total()); ?> <?php echo e(__('catalog::catalog.products') ?: 'results'); ?>

            </p>
        </div>
        <?php endif; ?>
    </div>
    
    <div class="relative w-[200px] shrink-0">
        <form method="get" action="<?php echo e(request()->url()); ?>" id="sort-form" class="block js-category-sort-form">
            <?php $__currentLoopData = request()->query(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $k => $v): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($k !== 'sort' && $k !== 'dir'): ?>
                <?php $__currentLoopData = (array)$v; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $vv): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php if($vv !== '' && $vv !== null && trim((string)$vv) !== ''): ?>
                <input type="hidden" name="<?php echo e($k); ?>" value="<?php echo e($vv); ?>">
                <?php endif; ?>
                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                <?php endif; ?>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
            <select name="sort" id="category-sort-select" class="filter-select label w-full js-category-sort-select" aria-label="<?php echo e(__('catalog::catalog.sorting')); ?>">
                <option value="position" <?php echo e(($sortBy ?? '') === 'position' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_position')); ?></option>
                <option value="name" <?php echo e(($sortBy ?? '') === 'name' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_name')); ?></option>
                <option value="price" <?php echo e(($sortBy ?? '') === 'price' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_price')); ?></option>
                <option value="newest" <?php echo e(($sortBy ?? '') === 'newest' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_newest')); ?></option>
                <option value="on_sale" <?php echo e(($sortBy ?? '') === 'on_sale' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_on_sale')); ?></option>
                <option value="bestseller" <?php echo e(($sortBy ?? '') === 'bestseller' ? 'selected' : ''); ?>><?php echo e(__('catalog::catalog.sort_bestseller')); ?></option>
            </select>
            <span class="nice-select-label" aria-hidden="true" style="pointer-events: none;"><?php echo e(__('catalog::catalog.sorting')); ?></span>
        </form>
    </div>
</div>


<?php if(in_array($displayMode ?? 'products_and_page', ['products', 'products_and_page'])): ?>
    <?php if($products->isEmpty()): ?>
    <div class="text-center py-20">
        <div class="inline-flex items-center justify-center w-24 h-24 rounded-full bg-gray-100 mb-6">
            <i class="hgi hgi-stroke hgi-package text-5xl text-light-disabled-text"></i>
        </div>
        <p class="text-lg text-light-secondary-text"><?php echo e(__('catalog::catalog.no_products_in_category') ?: 'No products in this category yet.'); ?></p>
    </div>
    <?php else: ?>
    <?php if($viewMode === 'list'): ?>
    
    <div class="flex flex-col gap-y-6 pb-12">
        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php
            $productPath = method_exists($product, 'getStorefrontPath') ? $product->getStorefrontPath($store?->id) : null;
            $productUrl = $productPath ? url('/' . $productPath) : url('/product/' . ($product->getSlug() ?: $product->id));
            $hasDiscount = $product->special_price && (float)$product->special_price < (float)$product->price;
            $displayPrice = $hasDiscount ? $product->special_price : $product->price;
            $oldPrice = $hasDiscount ? $product->price : null;
            $discountPct = $hasDiscount && $product->price > 0 ? round((1 - (float)$product->special_price / (float)$product->price) * 100) : 0;
            $canAddDirect = method_exists($product, 'isSimple') ? $product->isSimple() : (($product->type ?? '') === 'simple');
            $isNew = $product->created_at && $product->created_at->diffInDays(now(), false) <= 30;
            $badgeLabel = $hasDiscount ? __('catalog::catalog.badge_akcija') : ($isNew ? __('catalog::catalog.badge_novo') : ($product->is_bestseller ? __('catalog::catalog.badge_najprodavanije') : null));
        ?>
        <div class="border border-gray-300 rounded-2xl p-4">
            <div class="flex items-center flex-col md:flex-row gap-4 cursor-pointer group">
                <div class="md:w-[120px] w-full md:h-[120px] aspect-square md:aspect-auto rounded-xl bg-[#F4F5F6] overflow-hidden relative shrink-0">
                    <?php echo $__env->make('catalog::storefront.product-editor.card-edit-btn', [
                        'product' => $product,
                        'canEditProducts' => $canEditProducts ?? false,
                    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    <?php echo $__env->make('catalog::storefront.partials.product-seo-card-badge', [
                        'product' => $product,
                        'productSeoSummaries' => $productSeoSummaries ?? [],
                    ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
                    <a href="<?php echo e($productUrl); ?>" class="block w-full h-full">
                        <?php if($product->getImageUrl()): ?>
                        <img src="<?php echo e($product->getImageUrl()); ?>" alt="<?php echo e($product->getName()); ?>" class="w-full h-full object-cover object-center rounded-xl">
                        <?php else: ?>
                        <div class="w-full h-full min-h-[120px] flex items-center justify-center text-light-disabled-text rounded-xl">
                            <i class="hgi hgi-stroke hgi-image text-5xl"></i>
                        </div>
                        <?php endif; ?>
                    </a>
                    <?php if($badgeLabel): ?>
                    <span class="product-type-badge absolute top-[11px] left-0 bg-primary text-white font-medium text-sm leading-[22px] px-2 rounded-r"><?php echo e($badgeLabel); ?></span>
                    <?php endif; ?>
                    <?php if($hasDiscount && $discountPct > 0): ?>
                    <span class="product-discount-badge absolute top-[11px] <?php echo e($badgeLabel ? 'left-20' : 'left-0'); ?> bg-error text-warning-lighter font-medium text-sm leading-[22px] px-1"><?php echo e($discountPct); ?>% OFF</span>
                    <?php endif; ?>
                </div>
                <div class="flex flex-col gap-y-3 flex-1 min-w-0">
                    <?php if(isset($category) && $category): ?>
                    <p class="text-sm leading-[22px] text-light-secondary-text"><?php echo e($category->name ?? ''); ?></p>
                    <?php endif; ?>
                    <?php if($product->brand): ?>
                    <p class="text-xs leading-[18px] text-light-disabled-text truncate"><?php echo e($product->brand->getName()); ?></p>
                    <?php endif; ?>
                    <a href="<?php echo e($productUrl); ?>" class="font-semibold text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out line-clamp-2"><?php echo e($product->getName()); ?></a>
                    <div class="flex items-center justify-between flex-1 flex-wrap gap-3">
                        <div class="flex items-center flex-col gap-y-3 sm:gap-y-0 sm:flex-row sm:items-center">
                            <div class="price-section flex items-center gap-x-3">
                                <span class="current-price font-semibold text-primary"><?php echo e(number_format((float)$displayPrice, 2)); ?> <?php echo e($store?->currency ?? 'RSD'); ?></span>
                                <?php if($oldPrice): ?>
                                <span class="old-price font-normal text-light-disabled-text line-through"><?php echo e(number_format((float)$oldPrice, 2)); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap shrink-0">
                            <?php if(auth()->guard()->check()): ?>
                            <form action="<?php echo e(route('account.wishlist.store')); ?>" method="post" class="inline js-add-to-wishlist-card">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                                <button type="submit" class="relative size-11 flex flex-none items-center justify-center rounded-full border border-gray-300 bg-white hover:bg-gray-50 transition-colors cursor-pointer js-product-card-action-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>">
                                    <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                                </button>
                            </form>
                            <?php else: ?>
                            <a href="<?php echo e(route('login')); ?>" class="relative size-11 flex flex-none items-center justify-center rounded-full border border-gray-300 bg-white hover:bg-gray-50 transition-colors cursor-pointer login-page-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('storefront::storefront.add_to_wishlist')); ?>">
                                <i class="hgi hgi-stroke hgi-favourite text-xl text-light-secondary-text"></i>
                            </a>
                            <?php endif; ?>
                            <?php if($canAddDirect): ?>
                            <form action="<?php echo e(route('cart.store')); ?>" method="post" class="inline js-add-to-cart-card">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
                                <input type="hidden" name="quantity" value="1">
                                <input type="hidden" name="price" value="<?php echo e((float)$displayPrice); ?>">
                                <button type="submit" class="relative btn btn-primary px-6 py-3 rounded-[80px] inline-flex items-center justify-center gap-2 cursor-pointer js-product-card-action-btn before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('catalog::catalog.add_to_cart')); ?>">
                                    <i class="hgi hgi-stroke hgi-shopping-cart-02 text-[20px] leading-5 text-white"></i>
                                    <span><?php echo e(__('catalog::catalog.add_to_cart')); ?></span>
                                </button>
                            </form>
                            <?php else: ?>
                            <a href="<?php echo e($productUrl); ?>" class="relative btn btn-primary px-6 py-3 rounded-[80px] product-add-to-cart inline-flex items-center justify-center gap-2 cursor-pointer before:absolute before:left-[calc(50%-8px)] before:bottom-full before:z-9 before:border-8 before:border-transparent before:border-t-black before:opacity-0 before:invisible before:-mb-3.5 hover:before:opacity-100 hover:before:visible before:transition-all before:duration-300 after:absolute after:bottom-full after:left-1/2 after:-translate-x-1/2 after:rounded-sm after:bg-gray-800 after:whitespace-nowrap after:text-white after:text-xs after:leading-[18px] after:py-[3px] after:px-2 after:content-[attr(aria-label)] after:opacity-0 after:invisible after:transition-all after:duration-300 hover:after:opacity-100 hover:after:visible hover:after:-translate-y-2.5 hover:before:-translate-y-2.5" aria-label="<?php echo e(__('catalog::catalog.add_to_cart')); ?>">
                                <i class="hgi hgi-stroke hgi-shopping-cart-02 text-[20px] leading-5 text-white"></i>
                                <span><?php echo e(__('catalog::catalog.add_to_cart')); ?></span>
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php else: ?>
    <div class="grid grid-cols-12 gap-6 pb-12 items-stretch">
        <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
        <?php echo $__env->make('theme::partials.category-product-card', [
            'product' => $product,
            'store' => $store,
            'category' => $category ?? null,
            'gridColClass' => $gridColClass,
            'productSeoSummaries' => $productSeoSummaries ?? [],
            'canEditProducts' => $canEditProducts ?? false,
        ], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
    </div>
    <?php endif; ?>

    <?php if($products->hasPages()): ?>
    <div class="pt-4 js-category-pagination">
        <?php echo e($products->links('theme::pagination.blog')); ?>

    </div>
    <?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/category-products-section.blade.php ENDPATH**/ ?>