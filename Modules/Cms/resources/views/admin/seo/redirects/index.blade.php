@extends('layouts.app')

@section('page-title', __('cms::cms.redirects'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::cms.redirects'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::cms.redirects'), 'url' => null],
    ],
])
@endsection

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3"><span>{{ session('success') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3"><span>{{ session('error') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
@endif

<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            @can('seo.redirects.create')
            <a href="{{ route('cms.admin.redirects.create') }}" class="action-default primary">
                <span>+</span>
                <span>{{ __('cms::cms.create_redirect') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <form method="GET" action="{{ route('cms.admin.redirects.index') }}" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('cms::cms.store') }}</label>
                <select name="store_id" class="admin__control-select" style="width: 100%;">
                    <option value="">{{ __('cms::cms.all_stores') }}</option>
                    @foreach($stores as $s)
                    <option value="{{ $s->id }}" {{ ($filters['store_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit" class="action-secondary">{{ __('cms::cms.filter') }}</button>
                <a href="{{ route('cms.admin.redirects.index') }}" class="action-tertiary">{{ __('cms::cms.reset') }}</a>
            </div>
        </form>
        <span class="admin__control-support-text">{{ $redirects->total() }} {{ __('catalog::catalog.records_found') ?? 'records' }}</span>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('cms::cms.source_path') }}</th>
                    <th>{{ __('cms::cms.target_url') }}</th>
                    <th>{{ __('cms::cms.redirect_type') }}</th>
                    <th>{{ __('cms::cms.hits') }}</th>
                    <th>{{ __('cms::cms.store') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('cms::cms.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($redirects as $r)
                <tr>
                    <td><code>{{ $r->source_path }}</code></td>
                    <td>{{ $r->target_url }}</td>
                    <td>
                        <span style="display: inline-block; padding: 0.25rem 0.6rem; border-radius: 0.25rem; font-size: 0.85rem; font-weight: 600; background: #0d6efd; color: #fff;">{{ $r->redirect_type }}</span>
                    </td>
                    <td>{{ $r->hits }}</td>
                    <td>{{ $r->store?->name ?? '—' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                            @can('seo.redirects.update')
                            <a href="{{ route('cms.admin.redirects.edit', $r) }}" class="btn btn-sm btn-light-primary">Edit</a>
                            @endcan
                            @can('seo.redirects.delete')
                            <form action="{{ route('cms.admin.redirects.destroy', $r) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('cms::cms.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light" style="color: #dc3545;">Delete</button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" style="text-align: center; padding: 3rem; color: #666;">{{ __('cms::cms.no_redirects') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($redirects->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $redirects->firstItem() ?? 0 }} {{ __('catalog::catalog.of') ?? 'of' }} {{ $redirects->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($redirects->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $redirects->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $redirects->currentPage() }} / {{ $redirects->lastPage() }}</span>
            @if($redirects->hasMorePages())
                <a href="{{ $redirects->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
