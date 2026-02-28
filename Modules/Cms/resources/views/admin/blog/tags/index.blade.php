@extends('layouts.app')

@section('page-title', __('cms::blog.tags'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::blog.tags'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::blog.blog'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => __('cms::blog.tags'), 'url' => null],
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
            @can('create', \Modules\Cms\App\Models\BlogTag::class)
            <a href="{{ route('cms.admin.blog.tags.create') }}" class="action-default primary">
                <span>+</span>
                <span>{{ __('cms::blog.create_tag') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <form method="GET" action="{{ route('cms.admin.blog.tags.index') }}" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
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
                <a href="{{ route('cms.admin.blog.tags.index') }}" class="action-tertiary">{{ __('cms::cms.reset') }}</a>
            </div>
        </form>
        <span class="admin__control-support-text">{{ $tags->total() }} {{ __('catalog::catalog.records_found') ?? 'records' }}</span>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('cms::cms.name') }}</th>
                    <th>{{ __('cms::cms.slug') }}</th>
                    <th>{{ __('cms::blog.post_count') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('cms::cms.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tags as $tag)
                <tr>
                    <td>{{ $tag->name }}</td>
                    <td><code>/{{ $tag->slug }}</code></td>
                    <td>{{ $tag->posts_count ?? 0 }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                            @can('update', $tag)
                            <a href="{{ route('cms.admin.blog.tags.edit', $tag) }}" class="btn btn-sm btn-light-primary" title="{{ __('cms::cms.edit') }}">Edit</a>
                            @endcan
                            @can('delete', $tag)
                            <form action="{{ route('cms.admin.blog.tags.destroy', $tag) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('cms::cms.confirm_delete') }}')">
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
                    <td colspan="4" style="text-align: center; padding: 3rem; color: #666;">{{ __('cms::blog.no_tags') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($tags->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $tags->firstItem() ?? 0 }} {{ __('catalog::catalog.of') ?? 'of' }} {{ $tags->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($tags->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $tags->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $tags->currentPage() }} / {{ $tags->lastPage() }}</span>
            @if($tags->hasMorePages())
                <a href="{{ $tags->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
