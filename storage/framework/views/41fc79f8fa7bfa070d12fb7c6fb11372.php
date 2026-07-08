<!-- wishlist sidebar -->
<div data-state="close" data-wishlist-sidebar-url="<?php echo e(auth()->check() ? route('account.wishlist.sidebar') : ''); ?>" class="wishlist-sidebar flex fixed xl:top-[30px] xl:right-[22px] right-0 top-0 xl:h-[calc(100vh-52px)] h-full z-99 max-w-[600px] w-full bg-white xl:rounded-2xl rounded-none transition-all duration-250 ease-[cubic-bezier(0.645,0.045,0.355,1)] data-[state=open]:translate-x-0 data-[state=open]:opacity-100 data-[state=open]:visible data-[state=close]:translate-x-[200px] data-[state=close]:opacity-0 data-[state=close]:invisible">
    <div class="wishlist-products w-full h-full flex flex-col flex-1 min-h-0">
        <div id="wishlist-sidebar-content" class="flex flex-col flex-1 min-h-0 overflow-hidden">
            
            <div class="wishlist-sidebar-placeholder p-6 flex items-center justify-center text-light-disabled-text min-h-[200px]">
                <span><?php echo e(__('storefront::storefront.wishlist')); ?>...</span>
            </div>
        </div>
    </div>
</div>
<!-- end wishlist sidebar -->
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/partials/wishlist-sidebar.blade.php ENDPATH**/ ?>