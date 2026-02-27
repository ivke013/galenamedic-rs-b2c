@extends('layouts.app')
@section('page-title', __('cms::cms.edit_menu'))
@section('toolbar')
@include('partials.toolbar', ['title' => __('cms::cms.edit_menu'), 'breadcrumbs' => [['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')], ['label' => __('cms::cms.menus'), 'url' => route('cms.admin.menus.index')], ['label' => $menu->name, 'url' => null]]])
@endsection
@section('content')
@if(session('success'))<div class="alert alert-success alert-dismissible fade show mb-3"><span>{{ session('success') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

<div class="card">
    <div class="card-header">{{ $menu->name }} ({{ $menu->location }})</div>
    <div class="card-body">
        <form action="{{ route('cms.admin.menus.update', $menu) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label">{{ __('cms::cms.menu_items') }}</label>
                <p class="text-muted small">{{ __('cms::cms.menu_items_hint') }}</p>
                <div id="menu-items-list">
                    @foreach($menu->items()->orderBy('sort_order')->get() as $idx => $item)
                    @include('cms::admin.menus._item', ['item' => $item, 'idx' => $idx, 'cmsPages' => $cmsPages ?? collect()])
                    @endforeach
                </div>
            </div>
            <button type="submit" class="btn btn-primary">{{ __('cms::cms.save') }}</button>
            <a href="{{ route('cms.admin.menus.index') }}" class="btn btn-secondary">{{ __('cms::cms.cancel') }}</a>
        </form>
    </div>
</div>
@endsection
