{{--
  Brand Create/Edit - Form Scripts
  -------------------------------
  Summernote: Rich text editor za description (lokalno u admin temi)
  jQuery: Admin layout već uključuje jQuery - ne učitavati ponovo
--}}
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
@endpush

@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush

@include('media::partials.picker')

@push('scripts')
<script>
window.CatalogBrandFormConfig = {
    brandId: @json($brand->id ?? ''),
    isEdit: @json(isset($brand) && $brand->exists),
    brendoviFolderId: @json($brendoviFolderId ?? null),
    urls: {
        checkSlug: "{{ route('catalog.brands.check-slug') }}",
        suggestSlug: "{{ route('catalog.brands.suggest-slug') }}",
        index: "{{ route('catalog.brands.index') }}"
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
        redirectNo: @json(__('catalog::catalog.redirect_no'))
    }
};
</script>
<script src="{{ asset('modules/catalog/js/catalog-utils.js') }}"></script>
<script src="{{ asset('modules/catalog/js/brands-form.js') }}"></script>
@endpush
