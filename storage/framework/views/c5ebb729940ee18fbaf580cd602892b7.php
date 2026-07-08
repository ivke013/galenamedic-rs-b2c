<?php
    $products = $products ?? collect();
    $total = (int) ($total ?? 0);
    $query = $query ?? '';
    $store = $store ?? (function_exists('currentStore') ? currentStore() : null);
    $recent_searches = $recent_searches ?? [];
    $seeAllCount = max(0, $total - $products->count());
?>
<div class="header-search-results" data-query="<?php echo e(e($query)); ?>">
    <?php if($products->isNotEmpty()): ?>
    <div class="flex justify-between items-center mb-4">
        <p class="text-base font-bold text-light-primary-text tracking-tight">
            <?php echo e(__('storefront::storefront.search_results_products', ['count' => $total])); ?>

        </p>
        <a href="<?php echo e(route('storefront.search.index', ['q' => $query])); ?>" class="text-primary text-sm font-semibold hover:underline">
            <?php echo e($seeAllCount > 0 ? __('storefront::storefront.search_see_all_plus', ['count' => $seeAllCount]) : __('storefront::storefront.search_see_all')); ?>

        </a>
    </div>
    <?php endif; ?>
    <?php if($products->isEmpty()): ?>
        <p class="text-sm font-medium text-light-primary-text mb-2"><?php echo e(__('storefront::storefront.search_history_label')); ?></p>
        <ul class="header-search-recent-list space-y-1" data-recent-container>
            <?php $__currentLoopData = $recent_searches; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $recentQuery): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
            <li>
                <a href="<?php echo e(route('storefront.search.index', ['q' => $recentQuery])); ?>" class="text-primary text-sm font-medium hover:underline block py-1"><?php echo e(e($recentQuery)); ?></a>
            </li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
        <?php if(empty($recent_searches)): ?>
        <p class="text-sm text-gray-400 mt-1" data-recent-empty><?php echo e(__('storefront::storefront.search_history_empty')); ?></p>
        <?php endif; ?>
        <?php if(auth()->guard()->check()): ?>
        <?php if(count($recent_searches) > 0): ?>
        <form method="POST" action="<?php echo e(route('account.search-history.destroy')); ?>" class="mt-3 pt-2 border-t border-gray-100" data-search-history-destroy>
            <?php echo csrf_field(); ?>
            <?php echo method_field('DELETE'); ?>
            <button type="button" class="text-xs text-light-secondary-text hover:text-primary hover:underline" data-clear-logged-in-history><?php echo e(__('storefront::storefront.clear_search_history')); ?></button>
        </form>
        <?php endif; ?>
        <?php endif; ?>
        <?php if(auth()->guard()->guest()): ?>
        <div class="mt-3 pt-2 border-t border-gray-100" data-guest-clear-wrap>
            <button type="button" class="text-xs text-light-secondary-text hover:text-primary hover:underline" data-clear-guest-history><?php echo e(__('storefront::storefront.clear_search_history')); ?></button>
        </div>
        <?php endif; ?>
    <?php else: ?>
        <style>.header-search-results-list li{border-bottom:1px solid #e5e5e5;transition:background-color .3s ease;cursor:pointer}.header-search-results-list li:last-child{border-bottom:none}.header-search-results-list li:hover{background-color:#f0f0f0}</style>
        <ul class="header-search-results-list flex flex-col max-h-[70vh] overflow-y-auto">
            <?php $__currentLoopData = $products; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $product): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <li><?php echo $__env->make('theme::partials._header-search-product-card', ['product' => $product, 'store' => $store], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?></li>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
        </ul>
    <?php endif; ?>
</div>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/header-search-results.blade.php ENDPATH**/ ?>