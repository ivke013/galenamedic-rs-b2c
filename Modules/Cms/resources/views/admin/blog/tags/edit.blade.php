@extends('layouts.app')

@section('page-title', __('cms::blog.edit_tag'))

@push('scripts')
<script type="application/json" id="blog-tag-form-config">
{!! json_encode([
    'isEdit' => true,
    'tagId' => $tag->id,
    'routes' => ['checkSlug' => route('cms.admin.blog.tags.check-slug')],
    'messages' => ['slugAvailable' => __('cms::cms.slug_available'), 'slugTaken' => __('cms::cms.slug_taken')],
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}
</script>
<script src="{{ asset('modules/cms/js/blog-tag-form.js') }}"></script>
@endpush

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::blog.edit_tag'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::blog.blog'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => __('cms::blog.tags'), 'url' => route('cms.admin.blog.tags.index')],
        ['label' => $tag->name, 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('cms.admin.blog.tags.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="blog-tag-form" class="action-default primary">
                <span>{{ __('cms::cms.save') }}</span>
            </button>
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="blog-tag-form" action="{{ route('cms.admin.blog.tags.update', $tag) }}" method="POST">
        @csrf
        @method('PUT')
        @include('cms::admin.blog.tags._form', ['tag' => $tag, 'stores' => $stores])
    </form>
</div>
@endsection
