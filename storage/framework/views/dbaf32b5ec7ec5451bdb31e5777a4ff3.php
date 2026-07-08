<?php
    $categoryEditorArray = $categoryEditor->toArray();
    $sfCategoryEditorConfig = array_merge($categoryEditorArray, [
        'contentHtml' => [
            'description_above' => $categoryEditorArray['content']['description_above'] ?? '',
            'description_below' => $categoryEditorArray['content']['description_below'] ?? '',
        ],
        'i18n' => [
            'saved' => __('catalog::catalog.save'),
            'seoSaved' => __('catalog::catalog.save_seo'),
            'error' => __('catalog::catalog.save_error'),
            'slugAvailable' => __('catalog::catalog.slug_available'),
            'slugTaken' => __('catalog::catalog.slug_taken'),
            'redirectConfirmTitle' => __('catalog::catalog.redirect_confirm_title'),
            'redirectConfirmText' => __('catalog::catalog.redirect_confirm_text'),
            'redirectFrom' => __('catalog::catalog.redirect_from'),
            'redirectTo' => __('catalog::catalog.redirect_to'),
            'redirectYes' => __('catalog::catalog.redirect_yes'),
            'redirectNo' => __('catalog::catalog.redirect_no'),
            'redirectCreated' => __('catalog::catalog.redirect_created'),
            'savedNoRedirect' => __('catalog::catalog.saved_no_redirect'),
            'inlineEditHint' => __('catalog::catalog.content_block_edit_hint'),
            'categoryUpdated' => __('catalog::catalog.category_updated'),
            'contentBlockSaved' => __('catalog::catalog.content_block_saved'),
            'contentBlockNotFound' => __('catalog::catalog.content_block_not_found'),
            'contentBlockSave' => __('catalog::catalog.content_block_save'),
            'contentBlockCancel' => __('catalog::catalog.content_block_cancel'),
            'contentBlockEditing' => __('catalog::catalog.content_block_editing'),
            'contentBlockListAdd' => __('catalog::catalog.content_block_list_add'),
            'contentBlockListRemove' => __('catalog::catalog.content_block_list_remove'),
            'inlineEditFieldName' => __('catalog::catalog.inline_edit_field_category_name'),
            'inlineEditFieldH1' => __('catalog::catalog.inline_edit_field_h1'),
            'inlineEditFieldSnippet' => __('catalog::catalog.inline_edit_field_snippet'),
        ],
    ]);
?>
<?php $__env->startPush('scripts'); ?>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="<?php echo e(asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js')); ?>"></script>
<script>
window.SfCategoryEditor = <?php echo json_encode($sfCategoryEditorConfig, 15, 512) ?>;
</script>
<script src="<?php echo e(asset('modules/catalog/js/storefront-category-editor.js')); ?>?v=<?php echo e(@filemtime(public_path('modules/catalog/js/storefront-category-editor.js')) ?: time()); ?>"></script>
<script src="<?php echo e(asset('modules/catalog/js/storefront-category-inline-edit.js')); ?>?v=<?php echo e(@filemtime(public_path('modules/catalog/js/storefront-category-inline-edit.js')) ?: time()); ?>"></script>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/category-editor/init.blade.php ENDPATH**/ ?>