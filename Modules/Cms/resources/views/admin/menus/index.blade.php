@extends('layouts.app')

@section('page-title', __('cms::cms.menus'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::cms.menus'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.menus'), 'url' => null],
    ],
])
@endsection

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            @can('create', \Modules\Cms\App\Models\Menu::class)
            <a href="{{ route('cms.admin.menus.create') }}" class="action-default primary">
                <span>+</span>
                <span>{{ __('cms::cms.create_menu') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <span class="admin__control-support-text">{{ $menus->count() }} {{ __('catalog::catalog.records_found') ?? 'records' }}</span>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('cms::cms.location') }}</th>
                    <th>{{ __('cms::cms.name') }}</th>
                    <th>{{ __('cms::cms.store') }}</th>
                    <th>{{ __('cms::cms.status') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('cms::cms.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($menus as $menu)
                <tr>
                    <td><code>{{ $menu->location }}</code></td>
                    <td>{{ $menu->name }}</td>
                    <td>{{ $menu->store?->name ?? __('cms::cms.default') }}</td>
                    <td>
                        <span style="display: inline-block; padding: 0.25rem 0.6rem; border-radius: 0.25rem; font-size: 0.85rem; font-weight: 600; background: {{ $menu->is_active ? '#198754' : '#6c757d' }}; color: #fff;">
                            {{ $menu->is_active ? __('cms::cms.active') : __('cms::cms.inactive') }}
                        </span>
                    </td>
                    <td class="admin__data-grid-actions-cell">
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                            @can('update', $menu)
                            <a href="{{ route('cms.admin.menus.edit', $menu) }}" class="btn btn-sm btn-light-primary" title="{{ __('cms::cms.edit') }}">Edit</a>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 3rem; color: #666;">{{ __('cms::cms.no_menus') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
