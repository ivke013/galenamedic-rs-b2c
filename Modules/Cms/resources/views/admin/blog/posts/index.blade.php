@extends('layouts.app')

@section('page-title', __('cms::blog.posts'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('cms::blog.posts'),
    'breadcrumbs' => [
        ['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')],
        ['label' => __('cms::blog.blog'), 'url' => route('cms.admin.blog.posts.index')],
        ['label' => __('cms::blog.posts'), 'url' => null],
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
            @can('create', \Modules\Cms\App\Models\BlogPost::class)
            <a href="{{ route('cms.admin.blog.posts.create') }}" class="action-default primary">
                <span>+</span>
                <span>{{ __('cms::blog.create_post') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
        <form method="GET" action="{{ route('cms.admin.blog.posts.index') }}" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('cms::cms.store') }}</label>
                <select name="store_id" class="admin__control-select" style="width: 100%;">
                    <option value="">{{ __('cms::cms.all_stores') }}</option>
                    @foreach($stores as $s)
                    <option value="{{ $s->id }}" {{ ($filters['store_id'] ?? '') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('cms::cms.status') }}</label>
                <select name="status" class="admin__control-select" style="width: 100%;">
                    <option value="">{{ __('cms::cms.all') }}</option>
                    <option value="draft" {{ ($filters['status'] ?? '') === 'draft' ? 'selected' : '' }}>{{ __('cms::cms.draft') }}</option>
                    <option value="published" {{ ($filters['status'] ?? '') === 'published' ? 'selected' : '' }}>{{ __('cms::cms.published') }}</option>
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('cms::blog.category') }}</label>
                <select name="category_id" class="admin__control-select" style="width: 100%;">
                    <option value="">{{ __('cms::cms.all') }}</option>
                    @foreach($categories as $c)
                    <option value="{{ $c->id }}" {{ ($filters['category_id'] ?? '') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('cms::blog.tag') }}</label>
                <select name="tag_id" class="admin__control-select" style="width: 100%;">
                    <option value="">{{ __('cms::cms.all') }}</option>
                    @foreach($tags as $t)
                    <option value="{{ $t->id }}" {{ ($filters['tag_id'] ?? '') == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0; min-width: 14rem;">
                <label class="admin__form-field-label">{{ __('cms::cms.search') }}</label>
                <input type="text" name="search" class="admin__control-text" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('cms::cms.search') }}" style="width: 100%;">
            </div>
            <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'updated_at' }}">
            <input type="hidden" name="dir" value="{{ $filters['dir'] ?? 'desc' }}">
            <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 15 }}">
            <div class="admin__form-field" style="margin: 0; display: flex; align-items: flex-end; gap: 0.5rem;">
                <button type="submit" class="action-secondary">{{ __('cms::cms.filter') }}</button>
                <a href="{{ route('cms.admin.blog.posts.index') }}" class="action-tertiary">{{ __('cms::cms.reset') }}</a>
            </div>
        </form>
        <span class="admin__control-support-text">{{ $posts->total() }} {{ __('catalog::catalog.records_found') ?? 'records' }}</span>
    </div>
</div>

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('cms::cms.title') }}</th>
                    <th>{{ __('cms::cms.slug') }}</th>
                    <th>{{ __('cms::blog.categories') }}</th>
                    <th>{{ __('cms::blog.tags') }}</th>
                    <th>{{ __('cms::cms.status') }}</th>
                    <th>{{ __('cms::blog.author') }}</th>
                    <th>{{ __('cms::cms.publish_at') }}</th>
                    <th>{{ __('cms::cms.updated_at') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('cms::cms.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($posts as $post)
                <tr>
                    <td>{{ $post->title }}</td>
                    <td><code>/{{ $post->slug }}</code></td>
                    <td>
                        @foreach($post->categories->take(3) as $c)
                        <span class="badge bg-secondary me-1">{{ $c->name }}</span>
                        @endforeach
                        @if($post->categories->count() > 3)
                        <span class="text-muted">+{{ $post->categories->count() - 3 }}</span>
                        @endif
                        @if($post->categories->isEmpty())—@endif
                    </td>
                    <td>
                        @foreach($post->tags->take(3) as $t)
                        <span class="badge bg-light text-dark border me-1">{{ $t->name }}</span>
                        @endforeach
                        @if($post->tags->count() > 3)
                        <span class="text-muted">+{{ $post->tags->count() - 3 }}</span>
                        @endif
                        @if($post->tags->isEmpty())—@endif
                    </td>
                    <td>
                        <span style="display: inline-block; padding: 0.25rem 0.6rem; border-radius: 0.25rem; font-size: 0.85rem; font-weight: 600; background: {{ $post->status === 'published' ? '#198754' : '#6c757d' }}; color: #fff;">
                            {{ $post->status === 'published' ? __('cms::cms.published') : __('cms::cms.draft') }}
                        </span>
                    </td>
                    <td>{{ $post->author?->name ?? '—' }}</td>
                    <td>{{ $post->publish_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $post->updated_at?->format('d.m.Y H:i') }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                            @can('update', $post)
                            <a href="{{ route('cms.admin.blog.posts.edit', $post) }}" class="btn btn-sm btn-light-primary" title="{{ __('cms::cms.edit') }}">Edit</a>
                            @endcan
                            @can('view', $post)
                            <a href="{{ route('cms.admin.blog.preview', $post) }}" class="btn btn-sm btn-light" target="_blank" title="{{ __('cms::cms.preview') }}">Preview</a>
                            @endcan
                            @can('delete', $post)
                            <form action="{{ route('cms.admin.blog.posts.destroy', $post) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('cms::cms.confirm_delete') }}')">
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
                    <td colspan="9" style="text-align: center; padding: 3rem; color: #666;">{{ __('cms::blog.no_posts') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($posts->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $posts->firstItem() ?? 0 }} {{ __('catalog::catalog.of') ?? 'of' }} {{ $posts->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($posts->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $posts->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $posts->currentPage() }} / {{ $posts->lastPage() }}</span>
            @if($posts->hasMorePages())
                <a href="{{ $posts->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif
@endsection
