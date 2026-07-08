
<?php $__env->startPush('styles'); ?>
<style>
.seo-progress-wrap { display: flex; align-items: center; gap: 0.5rem; }
.seo-progress-wrap .seo-progress-bar { flex: 1; height: 6px; background: #e9ecef; border-radius: 3px; overflow: hidden; }
.seo-progress-wrap .seo-progress-fill { height: 100%; background: #6c757d; transition: width 0.2s, background 0.2s; }
.seo-progress-wrap.seo-optimal .seo-progress-fill { background: #198754; }
.seo-progress-wrap.seo-warning .seo-progress-fill { background: #fd7e14; }
.seo-progress-wrap.seo-over .seo-progress-fill { background: #dc3545; }
.seo-progress-wrap .seo-progress-label { font-size: 0.875rem; color: #6c757d; min-width: 4rem; }
.seo-serp-preview { padding: 1rem; border: 1px solid #e9ecef; border-radius: 8px; background: #f8f9fa; margin-top: 0.5rem; }
.seo-serp-preview.seo-serp-desktop { max-width: 600px; }
.seo-serp-preview.seo-serp-mobile { max-width: 384px; }
.seo-serp-url { color: #202124; font-size: 0.875rem; margin-bottom: 0.25rem; }
.seo-serp-title { color: #1a0dab; font-size: 1.25rem; cursor: pointer; margin-bottom: 0.25rem; }
.seo-serp-title:hover { text-decoration: underline; }
.seo-serp-desc { color: #4d5156; font-size: 0.875rem; line-height: 1.4; }
</style>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('vendor-styles'); ?>
<link href="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css')); ?>" rel="stylesheet" type="text/css" />
<?php $__env->stopPush(); ?>

<?php $__env->startPush('vendor-scripts'); ?>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js')); ?>"></script>
<?php $__env->stopPush(); ?>

<?php $__env->startPush('scripts'); ?>
<script>
window.CatalogBrandFormConfig = {
    brandId: <?php echo json_encode($brand->id ?? '', 15, 512) ?>,
    isEdit: <?php echo json_encode(isset($brand) && $brand->exists, 15, 512) ?>,
    urls: {
        checkSlug: "<?php echo e(route('catalog.brands.check-slug')); ?>",
        suggestSlug: "<?php echo e(route('catalog.brands.suggest-slug')); ?>",
        index: "<?php echo e(route('catalog.brands.index')); ?>",
        revisions: <?php echo json_encode(isset($brand) && $brand->exists ? route('catalog.brands.revisions', $brand) : '', 512) ?>
    },
    messages: {
        slugAvailable: <?php echo json_encode(__('catalog::catalog.slug_available'), 15, 512) ?>,
        slugTaken: <?php echo json_encode(__('catalog::catalog.slug_taken'), 15, 512) ?>,
        saved: <?php echo json_encode(__('catalog::catalog.saved'), 15, 512) ?>,
        savedNoRedirect: <?php echo json_encode(__('catalog::catalog.saved_no_redirect'), 15, 512) ?>,
        saveError: <?php echo json_encode(__('catalog::catalog.save_error'), 15, 512) ?>,
        redirectCreated: <?php echo json_encode(__('catalog::catalog.redirect_created'), 15, 512) ?>,
        redirectFrom: <?php echo json_encode(__('catalog::catalog.redirect_from'), 15, 512) ?>,
        redirectTo: <?php echo json_encode(__('catalog::catalog.redirect_to'), 15, 512) ?>,
        redirectConfirmTitle: <?php echo json_encode(__('catalog::catalog.redirect_confirm_title'), 15, 512) ?>,
        redirectConfirmText: <?php echo json_encode(__('catalog::catalog.redirect_confirm_text'), 15, 512) ?>,
        redirectYes: <?php echo json_encode(__('catalog::catalog.redirect_yes'), 15, 512) ?>,
        redirectNo: <?php echo json_encode(__('catalog::catalog.redirect_no'), 15, 512) ?>,
        confirmRemoveYes: <?php echo json_encode(__('catalog::catalog.confirm_remove_yes'), 15, 512) ?>,
        confirmRemoveNo: <?php echo json_encode(__('catalog::catalog.confirm_remove_no'), 15, 512) ?>,
        selectSupplier: <?php echo json_encode(__('catalog::catalog.select_supplier'), 15, 512) ?>,
        noRevisionsYet: <?php echo json_encode(__('catalog::catalog.no_revisions_yet'), 15, 512) ?>,
        loading: <?php echo json_encode(__('catalog::catalog.loading'), 15, 512) ?>
    }
};
</script>
<script src="<?php echo e(asset('modules/catalog/js/catalog-utils.js')); ?>"></script>
<script src="<?php echo e(asset('modules/catalog/js/brands-form.js')); ?>"></script>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/brands/form-scripts.blade.php ENDPATH**/ ?>