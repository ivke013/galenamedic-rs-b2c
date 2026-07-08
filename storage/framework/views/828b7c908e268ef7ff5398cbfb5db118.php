<?php
    $shellConfig = \Modules\Catalog\App\Support\StorefrontProductEditor::shellConfig();
    $sfProductEditorConfig = array_merge($shellConfig, [
        'i18n' => \Modules\Catalog\App\Support\StorefrontProductEditor::i18n(),
    ]);
?>
<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js')); ?>"></script>
<script>
window.SfProductEditor = <?php echo json_encode($sfProductEditorConfig, 15, 512) ?>;
</script>
<script src="<?php echo e(asset('modules/catalog/js/storefront-product-editor.js')); ?>?v=<?php echo e(@filemtime(public_path('modules/catalog/js/storefront-product-editor.js')) ?: time()); ?>"></script>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/product-editor/init-list.blade.php ENDPATH**/ ?>