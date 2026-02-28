@extends('layouts.app')

@section('page-title', __('cms::blog.edit_post'))

@include('cms::admin.blog.posts._post-form-scripts', ['post' => $post])

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::blog.edit_post'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::blog.blog'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => __('cms::blog.posts'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => $post->title, 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('cms.admin.blog.posts.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="blog-post-form" class="action-default primary">
                <span>{{ __('cms::cms.save') }}</span>
            </button>
            @can('view', $post)
            <a href="{{ route('cms.admin.blog.preview', $post) }}" class="action-secondary" target="_blank">
                <span>{{ __('cms::cms.preview') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="blog-post-form" action="{{ route('cms.admin.blog.posts.update', $post) }}" method="POST">
        @csrf
        @method('PUT')
        @include('cms::admin.blog.posts._form', ['post' => $post, 'stores' => $stores, 'categories' => $categories, 'tags' => $tags, 'users' => $users])
    </form>
</div>
@endsection
