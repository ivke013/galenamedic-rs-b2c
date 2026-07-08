@php
    $shellConfig = \Modules\Catalog\App\Support\StorefrontProductEditor::shellConfig();
    $sfProductEditorConfig = array_merge($shellConfig, [
        'i18n' => \Modules\Catalog\App\Support\StorefrontProductEditor::i18n(),
    ]);
@endphp
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.0.13/dist/js/select2.min.js"></script>
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
<script>
window.SfProductEditor = @json($sfProductEditorConfig);
</script>
<script src="{{ asset('modules/catalog/js/storefront-product-editor.js') }}?v={{ @filemtime(public_path('modules/catalog/js/storefront-product-editor.js')) ?: time() }}"></script>
@endpush
