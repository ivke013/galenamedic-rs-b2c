@extends('layouts.app')

@section('page-title', __('settings::settings.redirects'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('settings::settings.redirects'),
    'breadcrumbs' => [
        ['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')],
        ['label' => __('settings::settings.redirects'), 'url' => null],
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
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            <a href="{{ route('admin.settings.redirects.create') }}" class="action-default primary">
                <span>+</span>
                <span>{{ __('settings::settings.add_redirect') }}</span>
            </a>
        </div>
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <form method="GET" action="{{ route('admin.settings.redirects.index') }}" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('settings::settings.store') }}</label>
                <select name="store_id" class="admin__control-select" style="width: 100%;" onchange="this.form.submit()">
                    <option value="">{{ __('settings::settings.all_stores') }}</option>
                    @foreach($stores as $s)
                        <option value="{{ $s->id }}" {{ ($filters['store_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit" class="action-secondary">{{ __('cms::cms.filter') ?? 'Filter' }}</button>
                <a href="{{ route('admin.settings.redirects.index') }}" class="action-tertiary">{{ __('cms::cms.reset') ?? 'Reset' }}</a>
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
                    <th>{{ __('settings::settings.redirect_from') }}</th>
                    <th>{{ __('settings::settings.redirect_to') }}</th>
                    <th>{{ __('settings::settings.redirect_type') }}</th>
                    <th>{{ __('settings::settings.store') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('cms::cms.actions') ?? 'Actions' }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($redirects as $r)
                <tr>
                    <td><code>/{{ $r->request_path }}</code></td>
                    <td>
                        @if(in_array($r->redirect_type, [404, 410]))
                            <span style="color: #999;">—</span>
                        @else
                            <code>/{{ $r->target_path }}</code>
                        @endif
                    </td>
                    <td>
                        <span style="display: inline-block; padding: 0.25rem 0.6rem; border-radius: 0.25rem; font-size: 0.85rem; font-weight: 600; background: #e8f4fc; color: #514943;">
                            {{ $r->redirect_type }}
                        </span>
                    </td>
                    <td>{{ $r->store?->name ?? '-' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                            <a href="{{ route('admin.settings.redirects.edit', $r->id) }}" class="btn btn-sm btn-light-primary" title="{{ __('settings::settings.edit') }}">{{ __('settings::settings.edit') }}</a>
                            <form action="{{ route('admin.settings.redirects.destroy', $r->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('settings::settings.confirm_delete_redirect') }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light" style="color: #dc3545;">{{ __('cms::cms.delete') ?? 'Delete' }}</button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" style="text-align: center; padding: 3rem; color: #666;">{{ __('settings::settings.no_redirects') }}</td>
                </tr>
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
                <a href="{{ $redirects->withQueryString()->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $redirects->currentPage() }} / {{ $redirects->lastPage() }}</span>
            @if($redirects->hasMorePages())
                <a href="{{ $redirects->withQueryString()->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif

<p class="text-muted fs-7 mt-3">
    <a href="{{ route('admin.settings.index') }}" class="text-primary">{{ __('settings::settings.back_to_settings') }}</a>
</p>
@endsection
