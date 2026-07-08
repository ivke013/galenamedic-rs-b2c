@php
    $store = function_exists('currentStore') ? currentStore() : null;
    $metaTitle = $post->meta_title ?: $post->title;
    $metaDesc = $post->meta_description ?: $post->excerpt;
    $ogImage = $post->og_image ?: $post->featured_image;
    $renderedContent = $renderedContent ?? $post->content ?? '';
@endphp
@extends('theme::layouts.app')

@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', $metaDesc)
@section('robots', $post->meta_robots ?: 'index, follow')
@section('canonical', url()->current())
@section('og_type', 'article')
@if($ogImage)
@section('og_image', str_starts_with($ogImage, 'http') ? $ogImage : url($ogImage))
@endif

@section('content')
<!-- ========== Breadcrumb Section Start ========== -->
<div class="pb-8 pt-12">
    <div class="container">
        <div class="breadcrumb">
            <ul>
                <li>
                    <a href="{{ url('/') }}">
                        <span><i class="hgi hgi-stroke hgi-home-01 text-[20px]"></i></span>
                        {{ __('catalog::catalog.home', [], 'Home') }}
                    </a>
                </li>
                <li class="text-light-disabled-text">&#8226;</li>
                <li>
                    <a href="{{ route('storefront.blog.index') }}">{{ __('cms::blog.blog', [], 'Blog') }}</a>
                </li>
                <li class="text-light-disabled-text">&#8226;</li>
                <li><span class="line-clamp-1">{{ $post->title }}</span></li>
            </ul>
        </div>
    </div>
</div>
<!-- ========== Breadcrumb Section End ========== -->

<!-- ========== Blog Details Section Start ========== -->
<section class="pb-[70px]">
    <div class="container">
        @if($post->featured_image)
        <div
            class="blog-details-image h-[760px] w-full rounded-5xl bg-cover bg-no-repeat bg-top"
            style="background-image: url('{{ $post->featured_image }}')"
        ></div>
        @else
        <div class="blog-details-image h-[380px] w-full rounded-5xl bg-gray-200 flex items-center justify-center">
            <i class="hgi hgi-stroke hgi-image text-6xl text-gray-400"></i>
        </div>
        @endif
        <div class="blog-details-title-and-meta grid grid-cols-12 md:-translate-y-1/2 py-6">
            <div class="lg:col-span-10 lg:col-start-2 lg:col-end-12 col-span-12 text-center md:pt-6 md:px-6 md:pb-4 p-4 rounded-3xl bg-[#FFEB69]">
                @if($post->categories->isNotEmpty())
                <h6 class="text-primary category-name font-semibold">{{ $post->categories->first()->name }}</h6>
                @else
                <h6 class="text-primary category-name font-semibold">{{ __('cms::blog.blog') }}</h6>
                @endif
                <h1 class="my-4 blog-details-title font-bold font-urbanist text-light-primary-text text-3xl lg:text-4xl leading-tight">{{ $post->title }}</h1>
                <div class="blog-details-meta flex gap-y-6 md:gap-y-0 flex-col md:flex-row items-center justify-center">
                    @if($post->author)
                    <div class="blog-details-meta-item flex items-center gap-x-2 relative md:after:absolute md:after:h-4 md:after:w-px md:after:bg-[rgba(145,158,171,0.24)] md:after:top-1/2 md:after:-translate-y-1/2 md:after:right-0 md:pr-4">
                        <i class="hgi hgi-stroke hgi-user text-2xl leading-6 text-light-primary-text"></i>
                        <span class="text-light-primary-text text-base font-normal">{{ __('cms::blog.by') }} {{ $post->author->name }}</span>
                    </div>
                    @endif
                    <div class="blog-details-meta-item flex items-center gap-x-2 relative md:after:absolute md:after:h-4 md:after:w-px md:after:bg-[rgba(145,158,171,0.24)] md:after:top-1/2 md:after:-translate-y-1/2 md:after:right-0 md:pr-4 md:pl-4">
                        <i class="hgi hgi-stroke hgi-calendar-03 text-2xl leading-6 text-light-primary-text"></i>
                        <span class="text-light-primary-text text-base font-normal">{{ $post->publish_at?->format('d M Y') ?? $post->created_at->format('d M Y') }}</span>
                    </div>
                    <div class="blog-details-meta-item flex items-center gap-x-2 md:pl-4">
                        <i class="hgi hgi-stroke hgi-chatting-01 text-2xl leading-6 text-light-primary-text"></i>
                        <span class="text-light-primary-text text-base font-normal">({{ $post->view_count }})</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="blog-details-content grid grid-cols-12 mb-10">
            <div class="xl:col-span-8 xl:col-start-3 xl:col-end-11 col-span-12">
                <div class="prose prose-lg max-w-none blog-post-content text-light-primary-text">
                    {!! $renderedContent !!}
                </div>
            </div>
        </div>
        <div class="blog-details-action grid grid-cols-12 mb-[70px]">
            <div class="md:flex md:items-center md:justify-between md:gap-x-4 bg-gray-200 rounded-3xl p-6 xl:col-span-8 xl:col-start-3 xl:col-end-11 col-span-12">
                <div class="blog-tags flex items-center gap-x-2 md:mb-0 mb-6 flex-wrap md:flex-nowrap gap-y-2 md:gap-y-0">
                    @foreach($post->tags as $t)
                    <a href="{{ route('storefront.url', ['path' => 'blog/tag/' . $t->slug]) }}" class="blog-tag text-light-primary-text text-sm leading-[22px] bg-white rounded-[50px] px-3 py-[5px] hover:bg-primary hover:text-white transition-all duration-300">{{ $t->name }}</a>
                    @endforeach
                    @foreach($post->categories as $c)
                    <a href="{{ route('storefront.url', ['path' => 'blog/kategorija/' . $c->slug]) }}" class="blog-tag text-light-primary-text text-sm leading-[22px] bg-white rounded-[50px] px-3 py-[5px] hover:bg-primary hover:text-white transition-all duration-300">{{ $c->name }}</a>
                    @endforeach
                </div>
            </div>
        </div>
        @if($isPreview ?? false)
        <div class="xl:col-span-8 xl:col-start-3 xl:col-end-11 col-span-12 p-4 bg-amber-100 border border-amber-200 rounded-xl text-amber-800 mb-10">
            {{ __('cms::cms.preview_mode', [], 'Preview mode') }}
        </div>
        @endif
    </div>
</section>
<!-- ========== Blog Details Section End ========== -->
@endsection
