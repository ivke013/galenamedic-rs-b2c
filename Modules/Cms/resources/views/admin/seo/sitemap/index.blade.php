@extends('layouts.app')
@section('page-title', __('cms::cms.sitemap'))
@section('toolbar')
@include('partials.toolbar', ['title' => __('cms::cms.sitemap'), 'breadcrumbs' => [['label' => __('settings::settings.page_title'), 'url' => route('admin.settings.index')], ['label' => __('cms::cms.sitemap'), 'url' => null]]])
@endsection
@section('content')
@if(session('success'))
<div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
    <span>{{ session('success') }}</span>
    @if(session('sitemap_url'))
    <div class="mt-2">
        <a href="{{ session('sitemap_url') }}" target="_blank" rel="noopener" class="alert-link">
            {{ __('cms::cms.view_sitemap') ?? 'View sitemap' }} →
        </a>
    </div>
    @endif
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
@if(session('error'))<div class="alert alert-danger alert-dismissible fade show mb-3"><span>{{ session('error') }}</span><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif

<div class="card">
    <div class="card-header">{{ __('cms::cms.sitemap') }}</div>
    <div class="card-body">
        <p class="text-muted">{{ __('cms::cms.sitemap_description') }}</p>
        @can('seo.sitemap.regenerate')
        <form action="{{ route('admin.settings.sitemap.regenerate') }}" method="POST" class="mb-4">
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

        @if(!empty($sitemaps))
        <div class="border-top pt-4">
            <h6 class="mb-3">{{ __('cms::cms.generated_sitemaps') ?? 'Generated sitemaps' }}</h6>
            <div class="table-responsive">
                <table class="table table-row-bordered">
                    <thead>
                        <tr>
                            <th>{{ __('cms::cms.store') }}</th>
                            <th>{{ __('cms::cms.sitemap_url') ?? 'URL' }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sitemaps as $sm)
                        <tr>
                            <td>{{ $sm['store']->name }}</td>
                            <td><code class="fs-7">{{ $sm['url'] }}</code></td>
                            <td>
                                <a href="{{ $sm['url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-light-primary">
                                    {{ __('cms::cms.view_sitemap') ?? 'View' }}
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="text-muted fs-7 mb-0">
                {{ __('cms::cms.sitemap_robots_hint') ?? 'Add this URL to robots.txt: Sitemap: [your-sitemap-url]' }}
            </p>
        </div>
        @else
        <p class="text-muted fs-7">{{ __('cms::cms.no_sitemap_generated') ?? 'No sitemap generated yet. Select a store and click Regenerate.' }}</p>
        @endif
    </div>
</div>
@endsection
