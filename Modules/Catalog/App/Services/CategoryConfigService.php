<?php

namespace Modules\Catalog\App\Services;

use Illuminate\Support\Facades\Route;
use Modules\Media\App\Services\MediaService;

class CategoryConfigService
{
    public function __construct(
        protected MediaService $mediaService
    ) {}

    public function getCategoriesIndexConfig(?int $defaultCategoryId = null): array
    {
        return [
            'urls' => $this->getUrls(),
            'mediaFolders' => $this->getMediaFolderIds(),
            'defaultCategoryId' => $defaultCategoryId,
            'locale' => app()->getLocale(),
            't' => $this->getTranslations(),
        ];
    }

    /**
     * Folder IDs for category images (hero, gallery). Used when uploading from category form.
     */
    protected function getMediaFolderIds(): array
    {
        if (!class_exists(MediaService::class)) {
            return [];
        }
        $parent = $this->mediaService->getOrCreateFolderByName('Kategorije');
        $heroFolder = $this->mediaService->getOrCreateFolderByName('Hero', $parent->id);
        $galleryFolder = $this->mediaService->getOrCreateFolderByName('Galerija', $parent->id);
        $imageFolder = $this->mediaService->getOrCreateFolderByName('Slika', $parent->id);
        $ogFolder = $this->mediaService->getOrCreateFolderByName('OG', $parent->id);
        return [
            'hero' => $heroFolder->id,
            'gallery' => $galleryFolder->id,
            'image' => $imageFolder->id,
            'og' => $ogFolder->id,
        ];
    }

    protected function getUrls(): array
    {
        return [
            'tree' => route('catalog.categories.tree'),
            'store' => route('catalog.categories.store'),
            'categoriesBase' => url('admin/catalog/categories'),
            'checkSlug' => route('catalog.categories.check-slug'),
            'suggestSlug' => route('catalog.categories.suggest-slug'),
            'mediaUpload' => Route::has('media.upload') ? url(route('media.upload')) : '',
            'productsSearch' => Route::has('catalog.products.search') ? route('catalog.products.search') : '',
            'attributesSearch' => Route::has('catalog.attributes.search') ? route('catalog.attributes.search') : '',
            'storefrontUrl' => route('storefront.url', ['path' => '__PATH__']),
            'exportTree' => route('catalog.categories.export-tree'),
            'importTree' => route('catalog.categories.import-tree'),
            'importCsvPreview' => route('catalog.categories.import-csv-preview'),
            'importCsv' => route('catalog.categories.import-csv'),
            'duplicateWithOptions' => route('catalog.categories.duplicate-with-options'),
            'restore' => route('catalog.categories.restore', ['id' => '__ID__']),
            'revisions' => route('catalog.categories.revisions', ['category' => '__ID__']),
            'revert' => route('catalog.categories.revert', ['category' => '__ID__', 'activityId' => '__ACTIVITY_ID__']),
            'redirects' => route('catalog.categories.redirects', ['category' => '__ID__']),
        ];
    }

    protected function getTranslations(): array
    {
        return [
            'cannotMoveToDifferentRoot' => __('catalog::catalog.cannot_move_to_different_root'),
            'contextCreate' => __('catalog::catalog.context_create'),
            'enterCategoryName' => __('catalog::catalog.enter_category_name'),
            'saveError' => __('catalog::catalog.save_error'),
            'contextRename' => __('catalog::catalog.context_rename'),
            'contextDuplicate' => __('catalog::catalog.context_duplicate'),
            'contextCopy' => __('catalog::catalog.context_copy'),
            'contextCut' => __('catalog::catalog.context_cut'),
            'contextPaste' => __('catalog::catalog.context_paste'),
            'copySuccess' => __('catalog::catalog.copy_success'),
            'cutSuccess' => __('catalog::catalog.cut_success'),
            'pasteSuccess' => __('catalog::catalog.paste_success'),
            'root' => __('catalog::catalog.root'),
            'duplicateSuffix' => __('catalog::catalog.duplicate_suffix'),
            'duplicateConfirm' => __('catalog::catalog.duplicate_confirm'),
            'duplicateSuccess' => __('catalog::catalog.duplicate_success'),
            'cancel' => __('catalog::catalog.cancel'),
            'contextDelete' => __('catalog::catalog.context_delete'),
            'deleteConfirm' => __('catalog::catalog.delete_confirm'),
            'deleteConfirmSubcategories' => __('catalog::catalog.delete_confirm_subcategories'),
            'deleteSuccess' => __('catalog::catalog.delete_success'),
            'cannotDeleteHasProducts' => __('catalog::catalog.cannot_delete_has_products'),
            'reorderConfirm' => __('catalog::catalog.reorder_confirm'),
            'moveConfirmDetail' => __('catalog::catalog.move_confirm_detail'),
            'moveSuccess' => __('catalog::catalog.move_success'),
            'moveUndo' => __('catalog::catalog.move_undo'),
            'revertSuccess' => __('catalog::catalog.revert_success'),
            'slugAvailable' => __('catalog::catalog.slug_available'),
            'slugTaken' => __('catalog::catalog.slug_taken'),
            'redirectConfirmTitle' => __('catalog::catalog.redirect_confirm_title'),
            'redirectConfirmText' => __('catalog::catalog.redirect_confirm_text'),
            'redirectFrom' => __('catalog::catalog.redirect_from'),
            'redirectTo' => __('catalog::catalog.redirect_to'),
            'redirectYes' => __('catalog::catalog.redirect_yes'),
            'redirectNo' => __('catalog::catalog.redirect_no'),
            'saved' => __('catalog::catalog.saved'),
            'redirectCreated' => __('catalog::catalog.redirect_created'),
            'savedNoRedirect' => __('catalog::catalog.saved_no_redirect'),
            'loading' => __('catalog::catalog.loading'),
            'saving' => __('catalog::catalog.saving'),
            'deleting' => __('catalog::catalog.deleting'),
            'mediaUploaded' => __('media::media.uploaded'),
            'mediaUploadError' => __('media::media.upload_error'),
            'enterProductId' => __('catalog::catalog.enter_product_id'),
            'search_products_hint' => __('catalog::catalog.search_products_hint'),
            'viewProduct' => __('catalog::catalog.view_product'),
            'previewInStorefront' => __('catalog::catalog.preview_in_storefront'),
            'removeProductConfirm' => __('catalog::catalog.remove_product_confirm'),
            'renameConfirm' => __('catalog::catalog.rename_confirm'),
            'renameSuccess' => __('catalog::catalog.rename_success'),
            'deleteUndo' => __('catalog::catalog.delete_undo'),
            'restoreSuccess' => __('catalog::catalog.restore_success'),
            'exportTree' => __('catalog::catalog.export_tree'),
            'importTree' => __('catalog::catalog.import_tree'),
            'importCsv' => __('catalog::catalog.import_csv'),
            'importCsvHint' => __('catalog::catalog.import_csv_hint'),
            'mapColumnTo' => __('catalog::catalog.map_column_to'),
            'skip' => __('catalog::catalog.skip'),
            'parentPath' => __('catalog::catalog.parent_path'),
            'includeInMenu' => __('catalog::catalog.include_in_menu'),
            'customField' => __('catalog::catalog.custom_field'),
            'importCsvSuccess' => __('catalog::catalog.import_csv_success'),
            'duplicateWithChildren' => __('catalog::catalog.duplicate_with_children'),
            'duplicateParentOnly' => __('catalog::catalog.duplicate_parent_only'),
            'previewCategory' => __('catalog::catalog.preview_category'),
            'noPreview' => __('catalog::catalog.no_preview'),
            'loadMore' => __('catalog::catalog.load_more'),
            'noRevisionsYet' => __('catalog::catalog.no_revisions_yet'),
            'revertToRevision' => __('catalog::catalog.revert_to_revision'),
            'revertRevisionSuccess' => __('catalog::catalog.revert_revision_success'),
            'revertNoData' => __('catalog::catalog.revert_no_data'),
            'noRedirectsYet' => __('catalog::catalog.no_redirects_yet'),
            'customFieldCode' => __('catalog::catalog.custom_field_code'),
            'customFieldValue' => __('catalog::catalog.custom_field_value'),
            'seoPreviewDesktop' => __('catalog::catalog.seo_preview_desktop'),
            'seoPreviewMobile' => __('catalog::catalog.seo_preview_mobile'),
            'faqQuestion' => __('catalog::catalog.faq_question'),
            'faqAnswer' => __('catalog::catalog.faq_answer'),
            'faqRemove' => __('catalog::catalog.faq_remove'),
            'faqNew' => __('catalog::catalog.faq_new'),
        ];
    }
}
