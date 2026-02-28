@extends('layouts.app')

@section('page-title', __('cms::blog.categories'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::blog.categories'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::blog.blog'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => __('cms::blog.categories'), 'url' => null],
    ],
])
@endsection

@section('content')
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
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
            @can('create', \Modules\Cms\App\Models\BlogCategory::class)
            <a href="{{ route('cms.admin.blog.categories.create') }}" class="action-default primary">
                <span>+</span>
                <span>{{ __('cms::blog.create_category') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <form method="GET" action="{{ route('cms.admin.blog.categories.index') }}" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('cms::cms.store') }}</label>
                <select name="store_id" class="admin__control-select" style="width: 100%;">
                    <option value="">{{ __('cms::cms.all_stores') }}</option>
                    @foreach($stores as $s)
                    <option value="{{ $s->id }}" {{ ($filters['store_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 14rem;">
                <label class="admin__form-field-label">{{ __('cms::cms.search') }}</label>
                <input type="text" name="search" class="admin__control-text" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('cms::cms.search') }}" style="width: 100%;">
            </div>
            <div class="admin__form-field" style="margin: 0; display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit" class="action-secondary">{{ __('cms::cms.filter') }}</button>
                <a href="{{ route('cms.admin.blog.categories.index') }}" class="action-tertiary">{{ __('cms::cms.reset') }}</a>
            </div>
        </form>
        <span class="admin__control-support-text">{{ $categories->total() }} {{ __('catalog::catalog.records_found') ?? 'records' }}</span>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('cms::cms.name') }}</th>
                    <th>{{ __('cms::cms.slug') }}</th>
                    <th>{{ __('cms::blog.parent_category') }}</th>
                    <th>{{ __('cms::blog.post_count') }}</th>
                    <th>{{ __('cms::blog.sort_order') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('cms::cms.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                <tr>
                    <td>{{ $category->name }}</td>
                    <td><code>/{{ $category->slug }}</code></td>
                    <td>{{ $category->parent?->name ?? '—' }}</td>
                    <td>{{ $category->posts_count ?? 0 }}</td>
                    <td>{{ $category->sort_order ?? 0 }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                            @can('update', $category)
                            <a href="{{ route('cms.admin.blog.categories.edit', $category) }}" class="btn btn-sm btn-light-primary" title="{{ __('cms::cms.edit') }}">Edit</a>
                            @endcan
                            @can('delete', $category)
                            <form action="{{ route('cms.admin.blog.categories.destroy', $category) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('cms::cms.confirm_delete') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light" style="color: #dc3545;" title="{{ __('cms::cms.delete') }}">Delete</button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align: center; padding: 3rem; color: #666;">{{ __('cms::blog.no_categories') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($categories->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $categories->firstItem() ?? 0 }} {{ __('catalog::catalog.of') ?? 'of' }} {{ $categories->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($categories->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $categories->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $categories->currentPage() }} / {{ $categories->lastPage() }}</span>
            @if($categories->hasMorePages())
                <a href="{{ $categories->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
