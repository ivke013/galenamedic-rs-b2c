@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $metaTitle = $post->meta_title ?: $post->title;
    $metaDesc = $post->meta_description ?: $post->excerpt;
    $ogImage = $post->og_image ?: $post->featured_image;
    $renderedContent = $renderedContent ?? $post->content ?? '';
@endphp

@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', $metaDesc)
@section('meta_robots', $post->meta_robots ?? '')
@section('og_type', 'article')
@if($ogImage)
@section('og_image', str_starts_with($ogImage, 'http') ? $ogImage : url($ogImage))
@endif

@section('content')
<article class="blog-post bg-white min-h-screen">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
        {{-- Breadcrumb --}}
        <nav class="mb-8" aria-label="Breadcrumb">
            <ol class="flex items-center flex-wrap gap-2 text-sm text-gray-500">
                <li><a href="{{ url('/') }}" class="inline-flex items-center text-gray-500 hover:text-teal-600">{{ __('catalog::catalog.home', [], 'Home') }}</a></li>
                <li><a href="{{ route('storefront.blog.index') }}" class="inline-flex items-center text-gray-500 hover:text-teal-600">{{ __('cms::blog.blog', [], 'Blog') }}</a></li>
                <li class="flex items-center gap-2">
                    <span class="text-gray-300">/</span>
                    <span class="text-gray-900 font-semibold line-clamp-1">{{ $post->title }}</span>
                </li>
            </ol>
        </nav>

        <header class="mb-8">
            @if($post->featured_image)
            <div class="aspect-video rounded-xl overflow-hidden mb-6 bg-gray-100">
                <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
            </div>
            @endif
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 tracking-tight">{{ $post->title }}</h1>
            <div class="mt-4 flex flex-wrap gap-4 text-sm text-gray-500">
                @if($post->author)
                <span>{{ $post->author->name }}</span>
                @endif
                <time datetime="{{ $post->publish_at?->toIso8601String() ?? $post->created_at->toIso8601String() }}">
                    {{ $post->publish_at?->format('d.m.Y H:i') ?? $post->created_at->format('d.m.Y H:i') }}
                </time>
                @if($post->view_count)
                <span>{{ $post->view_count }} {{ __('cms::blog.views', 'views') }}</span>
                @endif
            </div>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach($post->categories as $c)
                <a href="{{ route('storefront.url', ['path' => 'blog/kategorija/' . $c->slug]) }}" class="text-sm px-3 py-1 bg-teal-100 text-teal-800 rounded-full hover:bg-teal-200">{{ $c->name }}</a>
                @endforeach
                @foreach($post->tags as $t)
                <a href="{{ route('storefront.url', ['path' => 'blog/tag/' . $t->slug]) }}" class="text-sm px-3 py-1 bg-gray-100 text-gray-700 rounded-full hover:bg-gray-200">{{ $t->name }}</a>
                @endforeach
            </div>
        </header>

        <div class="prose prose-lg max-w-none blog-post-content">
            {!! $renderedContent !!}
        </div>

        @if($isPreview ?? false)
        <div class="mt-8 p-4 bg-amber-50 border border-amber-200 rounded-xl text-amber-800">
            {{ __('cms::cms.preview_mode', [], 'Preview mode') }}
        </div>
        @endif
    </div>
</article>
@endsection
