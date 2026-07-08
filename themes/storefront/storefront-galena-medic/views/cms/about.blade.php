@php
    $metaTitle = $page->meta_title ?: $page->title;
    $metaDesc = $page->meta_description ?? '';
    $renderedContent = $renderedContent ?? $page->content ?? '';
@endphp
@extends('theme::layouts.app')

@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', $metaDesc)
@section('robots', $page->meta_robots ?: 'index, follow')
@section('canonical', url()->current())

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
                <li><span class="line-clamp-1">{{ $page->title }}</span></li>
            </ul>
        </div>
    </div>
</div>
<!-- ========== Breadcrumb Section End ========== -->

<!-- ========== About Section Start (about.html structure) ========== -->
<section class="pb-[70px]">
    <div class="container">
        <div class="grid grid-cols-12 gap-x-[30px]">
            <div class="xl:col-span-8 col-span-12">
                <div class="md:flex justify-between">
                    <div class="lg:w-[644px] md:w-[400px] w-full md:pt-[56px] pb-10 order-2 md:order-1">
                        <h1 class="pb-6 font-bold font-urbanist text-light-primary-text text-3xl lg:text-4xl leading-tight wow animate__animated animate__fadeInUp" data-wow-delay=".2s">
                            {{ $page->title }}
                        </h1>
                        <div class="prose prose-lg max-w-none text-light-primary-text wow animate__animated animate__fadeInUp" data-wow-delay=".3s">
                            {!! $renderedContent !!}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- ========== About Section End ========== -->

@if($isPreview ?? false)
<div class="container mb-10">
    <div class="p-4 bg-amber-100 border border-amber-200 rounded-xl text-amber-800">
        {{ __('cms::cms.preview_mode') }}
    </div>
</div>
@endif
@endsection
