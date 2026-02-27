@php
    $page = $page ?? null;
    $isEdit = (bool) $page;
@endphp
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
@endpush
@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush
<script type="application/json" id="page-form-config">
{!! json_encode([
    'isEdit' => $isEdit,
    'pageId' => $page?->id,
    'pageSlug' => $page?->slug ?? '',
    'routes' => [
        'checkSlug' => route('cms.admin.pages.check-slug'),
        'blocksList' => route('cms.admin.pages.blocks-list'),
        'mediaUpload' => route('cms.admin.media.upload'),
    ],
    'messages' => [
        'slugAvailable' => __('cms::cms.slug_available'),
        'slugTaken' => __('cms::cms.slug_taken'),
        'addBlock' => __('cms::cms.add_block'),
        'redirect' => [
            'redirectConfirmTitle' => __('cms::cms.redirect_confirm_title'),
            'redirectConfirmText' => __('cms::cms.redirect_confirm_text'),
            'redirectFrom' => __('cms::cms.redirect_from'),
            'redirectTo' => __('cms::cms.redirect_to'),
            'redirectYes' => __('cms::cms.redirect_yes'),
            'redirectNo' => __('cms::cms.redirect_no'),
            'redirectCreatedSlug' => __('cms::cms.redirect_created_slug'),
        ],
    ],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) !!}
</script>
<script src="{{ asset('modules/cms/js/page-form.js') }}"></script>
