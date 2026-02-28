@extends('layouts.app')

@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $metaTitle = __('cms::blog.blog', [], 'Blog');
@endphp

@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', __('cms::blog.posts', [], 'Blog posts'))

@section('content')
<div class="blog-page bg-gradient-to-b from-gray-50/80 to-white min-h-screen">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 lg:py-12">
        {{-- Breadcrumb --}}
        <nav class="mb-8" aria-label="Breadcrumb">
            <ol class="flex items-center flex-wrap gap-2 text-sm text-gray-500">
                <li><a href="{{ url('/') }}" class="inline-flex items-center text-gray-500 hover:text-teal-600">{{ __('catalog::catalog.home', [], 'Home') }}</a></li>
                <li class="flex items-center gap-2">
                    <span class="text-gray-300">/</span>
                    <span class="text-gray-900 font-semibold">{{ __('cms::blog.blog', [], 'Blog') }}</span>
                </li>
            </ol>
        </nav>

        <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-8 tracking-tight">
            {{ __('cms::blog.blog', [], 'Blog') }}
        </h1>

        <div class="flex flex-col lg:flex-row gap-8">
            {{-- Main content --}}
            <div class="flex-1 min-w-0">
                {{-- Filters --}}
                <form method="get" action="{{ route('storefront.blog.index') }}" class="mb-8 flex flex-col sm:flex-row gap-4" id="blog-index-filters">
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('cms::cms.search', [], 'Search') }}" class="flex-1 border border-gray-300 rounded-xl px-4 py-2">
                    <select name="category" class="border border-gray-300 rounded-xl px-4 py-2" onchange="this.form.submit()">
                        <option value="">{{ __('cms::blog.all_categories', [], 'All categories') }}</option>
                        @foreach($categories as $c)
                        <option value="{{ $c->slug }}" {{ ($filters['category'] ?? '') === $c->slug ? 'selected' : '' }}>{{ $c->name }} ({{ $c->posts_count }})</option>
                        @endforeach
                    </select>
                    <select name="tag" class="border border-gray-300 rounded-xl px-4 py-2" onchange="this.form.submit()">
                        <option value="">{{ __('cms::blog.all_tags', [], 'All tags') }}</option>
                        @foreach($tags as $t)
                        <option value="{{ $t->slug }}" {{ ($filters['tag'] ?? '') === $t->slug ? 'selected' : '' }}>{{ $t->name }} ({{ $t->posts_count }})</option>
                        @endforeach
                    </select>
                    <button type="submit" class="bg-teal-600 hover:bg-teal-700 text-white font-semibold px-6 py-2 rounded-xl">{{ __('cms::cms.filter', [], 'Filter') }}</button>
                </form>

                @if($posts->isEmpty())
                <p class="text-gray-500 py-12 text-center">{{ __('cms::blog.no_posts', [], 'No posts found.') }}</p>
                @else
                <div class="space-y-8">
                    @foreach($posts as $post)
                    <article class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden hover:shadow-md transition-shadow">
                        <a href="{{ route('storefront.url', ['path' => 'blog/' . $post->slug]) }}" class="block">
                            @if($post->featured_image)
                            <div class="aspect-video bg-gray-100 overflow-hidden">
                                <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
                            </div>
                            @endif
                            <div class="p-6">
                                <h2 class="text-xl font-bold text-gray-900 hover:text-teal-600 transition-colors">{{ $post->title }}</h2>
                                @if($post->excerpt)
                                <p class="mt-2 text-gray-600 line-clamp-2">{{ $post->excerpt }}</p>
                                @endif
                                <div class="mt-4 flex flex-wrap gap-2">
                                    @foreach($post->categories->take(3) as $c)
                                    <span class="text-xs px-2 py-1 bg-teal-100 text-teal-800 rounded">{{ $c->name }}</span>
                                    @endforeach
                                    @foreach($post->tags->take(3) as $t)
                                    <span class="text-xs px-2 py-1 bg-gray-100 text-gray-700 rounded">{{ $t->name }}</span>
                                    @endforeach
                                </div>
                                <p class="mt-2 text-sm text-gray-400">{{ $post->publish_at?->format('d.m.Y') ?? $post->created_at->format('d.m.Y') }} · {{ $post->author?->name ?? '' }}</p>
                            </div>
                        </a>
                    </article>
                    @endforeach
                </div>

                @if($posts->hasPages())
                <div class="mt-8">
                    {{ $posts->links() }}
                </div>
                @endif
                @endif
            </div>

            {{-- Sidebar --}}
            <aside class="lg:w-72 flex-shrink-0">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-900 mb-4">{{ __('cms::blog.categories', [], 'Categories') }}</h3>
                    <ul class="space-y-2">
                        <li><a href="{{ route('storefront.blog.index') }}" class="text-gray-600 hover:text-teal-600">{{ __('cms::blog.all_categories', 'All') }}</a></li>
                        @foreach($categories as $c)
                        <li><a href="{{ route('storefront.blog.index', ['category' => $c->slug]) }}" class="text-gray-600 hover:text-teal-600">{{ $c->name }} ({{ $c->posts_count }})</a></li>
                        @endforeach
                    </ul>
                </div>
                <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-6">
                    <h3 class="font-bold text-gray-900 mb-4">{{ __('cms::blog.tags', [], 'Tags') }}</h3>
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('storefront.blog.index') }}" class="text-xs px-2 py-1 bg-gray-100 text-gray-700 rounded hover:bg-teal-100 hover:text-teal-800">{{ __('cms::blog.all_tags', 'All') }}</a>
                        @foreach($tags as $t)
                        <a href="{{ route('storefront.blog.index', ['tag' => $t->slug]) }}" class="text-xs px-2 py-1 bg-gray-100 text-gray-700 rounded hover:bg-teal-100 hover:text-teal-800">{{ $t->name }} ({{ $t->posts_count }})</a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>
@endsection
