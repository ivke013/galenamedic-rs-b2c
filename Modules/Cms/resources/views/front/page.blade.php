<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->meta_title ?: $page->title }}</title>
    @if($page->meta_description)
    <meta name="description" content="{{ $page->meta_description }}">
    @endif
    @if($page->meta_robots)
    <meta name="robots" content="{{ $page->meta_robots }}">
    @endif
    @if($page->canonical_url)
    <link rel="canonical" href="{{ str_starts_with($page->canonical_url, 'http') ? $page->canonical_url : url('/' . ltrim($page->canonical_url, '/')) }}">
    @endif
    @if($page->og_title || $page->og_description)
    <meta property="og:title" content="{{ $page->og_title ?: $page->title }}">
    <meta property="og:description" content="{{ $page->og_description ?: $page->meta_description }}">
    @if($page->ogImage)
    <meta property="og:image" content="{{ $page->ogImage->url }}">
    @endif
    @endif
</head>
<body>
    <article class="cms-page" data-page-id="{{ $page->id }}">
        <header>
            <h1>{{ $page->title }}</h1>
        </header>
        <div class="cms-page-content">
            {!! $renderedContent !!}
        </div>
        @if($isPreview ?? false)
        <div class="alert alert-info mt-3" style="padding: 1rem; background: #e7f3ff; border: 1px solid #b3d7ff; border-radius: 0.25rem;">
            {{ __('cms::cms.preview_mode') }}
        </div>
        @endif
    </article>
</body>
</html>
