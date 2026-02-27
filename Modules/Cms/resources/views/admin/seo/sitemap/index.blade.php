@extends('layouts.app')
@section('page-title', __('cms::cms.sitemap'))
@section('toolbar')
@include('partials.toolbar', ['title' => __('cms::cms.sitemap'), 'breadcrumbs' => [['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')], ['label' => __('cms::cms.sitemap'), 'url' => null]]])
@endsection
@section('content')
@if(session('success'))<div class="alert alert-success alert-dismissible fade show mb-3"><span>{{ session('success') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible fade show mb-3"><span>{{ session('error') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

<div class="card">
    <div class="card-header">{{ __('cms::cms.sitemap') }}</div>
    <div class="card-body">
        <p class="text-muted">{{ __('cms::cms.sitemap_description') }}</p>
        @can('seo.sitemap.regenerate')
        <form action="{{ route('cms.admin.sitemap.regenerate') }}" method="POST" class="mb-4">
            @csrf
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">{{ __('cms::cms.store') }}</label>
                    <select name="store_id" class="form-select" required>
                        <option value="">{{ __('cms::cms.select_store') }}</option>
                        @foreach($stores as $s)
                        <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary">{{ __('cms::cms.regenerate_sitemap') }}</button>
                </div>
            </div>
        </form>
        @endcan
    </div>
</div>
@endsection
