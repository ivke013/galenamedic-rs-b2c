{{--
  Brand Create/Edit - Form Scripts
  -------------------------------
  Summernote: Rich text editor za description (lokalno u admin temi)
  jQuery: Admin layout već uključuje jQuery - ne učitavati ponovo
--}}
@push('styles')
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
@endpush

@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
@endpush

@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush

@push('scripts')
<script>
window.CatalogBrandFormConfig = {
    brandId: @json($brand->id ?? ''),
    isEdit: @json(isset($brand) && $brand->exists),
    urls: {
        checkSlug: "{{ route('catalog.brands.check-slug') }}",
        suggestSlug: "{{ route('catalog.brands.suggest-slug') }}",
        index: "{{ route('catalog.brands.index') }}",
        revisions: @json(isset($brand) && $brand->exists ? route('catalog.brands.revisions', $brand) : '')
    },
    messages: {
        slugAvailable: @json(__('catalog::catalog.slug_available')),
        slugTaken: @json(__('catalog::catalog.slug_taken')),
        saved: @json(__('catalog::catalog.saved')),
        savedNoRedirect: @json(__('catalog::catalog.saved_no_redirect')),
        saveError: @json(__('catalog::catalog.save_error')),
        redirectCreated: @json(__('catalog::catalog.redirect_created')),
        redirectFrom: @json(__('catalog::catalog.redirect_from')),
        redirectTo: @json(__('catalog::catalog.redirect_to')),
        redirectConfirmTitle: @json(__('catalog::catalog.redirect_confirm_title')),
        redirectConfirmText: @json(__('catalog::catalog.redirect_confirm_text')),
        redirectYes: @json(__('catalog::catalog.redirect_yes')),
        redirectNo: @json(__('catalog::catalog.redirect_no')),
        confirmRemoveYes: @json(__('catalog::catalog.confirm_remove_yes')),
        confirmRemoveNo: @json(__('catalog::catalog.confirm_remove_no')),
        selectSupplier: @json(__('catalog::catalog.select_supplier')),
        noRevisionsYet: @json(__('catalog::catalog.no_revisions_yet')),
        loading: @json(__('catalog::catalog.loading'))
    }
};
</script>
<script src="{{ asset('modules/catalog/js/catalog-utils.js') }}"></script>
<script src="{{ asset('modules/catalog/js/brands-form.js') }}"></script>
@endpush
