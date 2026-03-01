@if(session('sitemap_tip'))
<div class="alert alert-info alert-dismissible fade show mb-3 sitemap-tip-alert" role="alert" id="sitemap-tip-alert">
    <strong>{{ __('cms::cms.sitemap_tip_title') }}</strong>
    <p class="mb-0 mt-1">{{ __('cms::cms.sitemap_tip_message') }}</p>
    @can('seo.sitemap.regenerate')
    <button type="button" class="btn btn-sm btn-light-info mt-2 sitemap-regenerate-btn" id="sitemap-regenerate-btn" data-url="{{ route('admin.settings.sitemap.regenerate-ajax') }}">
        <span class="btn-text">{{ __('cms::cms.regenerate_sitemap') }} →</span>
        <span class="btn-loading d-none"><span class="spinner-border spinner-border-sm me-1"></span>{{ __('cms::cms.regenerating') }}</span>
    </button>
    @else
    <a href="{{ route('admin.settings.sitemap.index') }}" class="btn btn-sm btn-light-info mt-2">{{ __('cms::cms.regenerate_sitemap') }} →</a>
    @endcan
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
@endif
