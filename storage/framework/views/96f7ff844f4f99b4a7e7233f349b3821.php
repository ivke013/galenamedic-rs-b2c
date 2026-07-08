<?php
    $sfEditorData = $productEditor->toArray();
    $sfProductEditorConfig = array_merge($sfEditorData, [
        'i18n' => [
            'saved' => __('catalog::catalog.save'),
            'seoSaved' => __('catalog::catalog.save_seo'),
            'error' => __('catalog::catalog.save_error'),
            'loadFailed' => __('admin.search_no_results'),
            'loading' => __('catalog::catalog.loading_variations'),
            'noImages' => __('catalog::catalog.no_preview'),
            'selectBrand' => __('catalog::catalog.select_brand'),
            'aiGenerating' => __('catalog::catalog.ai_generating'),
            'aiApplied' => __('catalog::catalog.ai_applied'),
            'aiPreviewReady' => __('catalog::catalog.ai_preview_ready'),
            'aiPromptResetDone' => __('catalog::catalog.ai_prompt_reset_done'),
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
            'tabImageSeo' => __('catalog::catalog.tab_image_seo'),
            'imageSeoLoading' => __('catalog::catalog.image_seo_loading'),
            'imageSeoHighlight' => __('catalog::catalog.image_seo_highlight'),
            'imageSeoAllOk' => __('catalog::catalog.image_seo_all_ok'),
            'imageSeoSave' => __('catalog::catalog.image_seo_save'),
            'imageSeoSaved' => __('catalog::catalog.image_seo_saved'),
            'imageAlt' => __('catalog::catalog.image_alt'),
            'imageAltHint' => __('catalog::catalog.image_alt_hint'),
            'imageTitle' => __('catalog::catalog.image_title'),
            'imageTitleHint' => __('catalog::catalog.image_title_hint'),
            'imageSeoApply' => __('catalog::catalog.image_seo_apply'),
            'imageSeoGallery' => __('catalog::catalog.image_seo_gallery'),
            'imageSeoContent' => __('catalog::catalog.image_seo_content'),
            'imageSeoUseSuggestion' => __('catalog::catalog.image_seo_use_suggestion'),
            'imageSeoInlineHint' => __('catalog::catalog.image_seo_inline_hint'),
            'imageSeoAiSuggest' => __('catalog::catalog.image_seo_ai_suggest'),
            'imageSeoAiGenerating' => __('catalog::catalog.image_seo_ai_generating'),
            'imageSeoAiReady' => __('catalog::catalog.image_seo_ai_ready'),
            'aiNotConfigured' => __('catalog::catalog.ai_not_configured'),
            'imageSeoScore' => __('catalog::catalog.image_seo_score'),
            'contentBlockSaved' => __('catalog::catalog.content_block_saved'),
            'contentBlockEditHint' => __('catalog::catalog.content_block_edit_hint'),
            'contentBlockSave' => __('catalog::catalog.content_block_save'),
            'contentBlockCancel' => __('catalog::catalog.content_block_cancel'),
            'contentBlockEditing' => __('catalog::catalog.content_block_editing'),
            'contentBlockListAdd' => __('catalog::catalog.content_block_list_add'),
            'contentBlockListRemove' => __('catalog::catalog.content_block_list_remove'),
            'inlineEditHint' => __('catalog::catalog.inline_edit_hint'),
            'skuTaken' => __('catalog::catalog.sku_taken'),
            'inlineEditFieldName' => __('catalog::catalog.inline_edit_field_name'),
            'inlineEditFieldSku' => __('catalog::catalog.inline_edit_field_sku'),
            'inlineEditFieldPrice' => __('catalog::catalog.inline_edit_field_price'),
            'inlineEditFieldSpecialPrice' => __('catalog::catalog.inline_edit_field_special_price'),
            'productCategoryInlineEditHint' => __('catalog::catalog.product_category_inline_edit_hint'),
            'productCategoriesSaved' => __('catalog::catalog.product_categories_saved'),
            'categoryRequired' => __('catalog::catalog.category_required'),
            'searchCategories' => __('catalog::catalog.search_categories'),
            'selectCategories' => __('catalog::catalog.select_categories'),
            'productDeleteTitle' => __('catalog::catalog.product_delete_confirm_title'),
            'productDeleteText' => __('catalog::catalog.product_delete_confirm_text', ['sku' => $sfEditorData['general']['sku'] ?? '']),
            'productDeletePlaceholder' => __('catalog::catalog.product_delete_confirm_placeholder'),
            'productDeleteButton' => __('catalog::catalog.product_delete_button'),
            'productDeleteConfirm' => __('catalog::catalog.product_delete_confirm_action'),
            'productDeleteCancel' => __('catalog::catalog.product_delete_cancel'),
            'productDeleted' => __('catalog::catalog.product_deleted'),
            'productDeleteSkuMismatch' => __('catalog::catalog.product_delete_sku_mismatch'),
            'productDeleteFailed' => __('catalog::catalog.product_delete_failed'),
        ],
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
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/storefront/product-editor/init.blade.php ENDPATH**/ ?>