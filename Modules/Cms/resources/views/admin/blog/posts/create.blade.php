@extends('layouts.app')

@section('page-title', __('cms::blog.create_post'))

@include('cms::admin.blog.posts._post-form-scripts', ['post' => null])

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::blog.create_post'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::blog.blog'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => __('cms::blog.posts'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => __('cms::blog.create_post'), 'url' => null],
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
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="blog-post-form" action="{{ route('cms.admin.blog.posts.store') }}" method="POST">
        @csrf
        @include('cms::admin.blog.posts._form', ['post' => null, 'stores' => $stores, 'categories' => $categories, 'tags' => $tags, 'users' => $users])
    </form>
</div>
@endsection
