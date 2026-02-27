@extends('layouts.app')
@section('page-title', __('cms::cms.menus'))
@section('toolbar')
@include('partials.toolbar', ['title' => __('cms::cms.menus'), 'breadcrumbs' => [['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')], ['label' => __('cms::cms.menus'), 'url' => null]]])
@endsection
@section('content')
@if(session('success'))<div class="alert alert-success alert-dismissible fade show mb-3"><span>{{ session('success') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
    <h3 class="card-title mb-0">{{ __('cms::cms.menus') }}</h3>
    @can('create', \Modules\Cms\App\Models\Menu::class)
    <a href="{{ route('cms.admin.menus.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('cms::cms.create_menu') }}</a>
    @endcan
</div>
    <div class="card-body">
        <table class="table table-hover">
            <thead><tr><th>{{ __('cms::cms.location') }}</th><th>{{ __('cms::cms.name') }}</th><th>{{ __('cms::cms.store') }}</th><th>{{ __('cms::cms.status') }}</th><th style="width:120px">{{ __('cms::cms.actions') }}</th></tr></thead>
            <tbody>
                @forelse($menus as $menu)
                <tr>
                    <td><code>{{ $menu->location }}</code></td>
                    <td>{{ $menu->name }}</td>
                    <td>{{ $menu->store?->name ?? __('cms::cms.default') }}</td>
                    <td><span class="badge bg-{{ $menu->is_active ? 'success' : 'secondary' }}">{{ $menu->is_active ? __('cms::cms.active') : __('cms::cms.inactive') }}</span></td>
                    <td>@can('update', $menu)<a href="{{ route('cms.admin.menus.edit', $menu) }}" class="btn btn-sm btn-primary"><i class="bi bi-pencil me-1"></i>{{ __('cms::cms.edit') }}</a>@endcan</td>
                </tr>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('cms::cms.no_menus') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
