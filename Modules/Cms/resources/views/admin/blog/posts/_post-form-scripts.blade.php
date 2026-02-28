@php
    $post = $post ?? null;
    $isEdit = (bool) $post;
@endphp
@push('vendor-styles')
<link href="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.css') }}" rel="stylesheet" type="text/css" />
@endpush
@push('vendor-scripts')
<script src="{{ asset('admin-default/assets/plugins/custom/summernote/summernote-lite.min.js') }}"></script>
@endpush
<script type="application/json" id="blog-post-form-config">
{!! json_encode([
    'isEdit' => $isEdit,
    'postId' => $post?->id,
    'postSlug' => $post?->slug ?? '',
    'routes' => [
        'checkSlug' => route('cms.admin.blog.check-slug'),
    ],
    'messages' => [
        'slugAvailable' => __('cms::cms.slug_available'),
        'slugTaken' => __('cms::cms.slug_taken'),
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
<script src="{{ asset('modules/cms/js/blog-post-form.js') }}"></script>
