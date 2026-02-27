@extends('layouts.app')

@section('page-title', __('cms::cms.edit_page'))

@include('cms::admin.pages._page-form-scripts', ['page' => $page])

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::cms.edit_page'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.pages'), 'url' => route('cms.admin.pages.index')],
        ['label' => $page->title, 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('cms.admin.pages.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="cms-page-form" class="action-default primary">
                <span>{{ __('cms::cms.save') }}</span>
            </button>
            @can('view', $page)
            <a href="{{ route('cms.admin.pages.preview', $page) }}" class="action-secondary" target="_blank">
                <span>{{ __('cms::cms.preview') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="container-fluid">
    <form id="cms-page-form" action="{{ route('cms.admin.pages.update', $page) }}" method="POST">
        @csrf
        @method('PUT')
        @include('cms::admin.pages._form', ['page' => $page, 'stores' => $stores])
    </form>
</div>
@endsection
