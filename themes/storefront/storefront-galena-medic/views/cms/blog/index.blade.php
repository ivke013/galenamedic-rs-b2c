@php
    $metaTitle = __('cms::blog.blog');
@endphp
@extends('theme::layouts.app')

@section('title', $metaTitle)
@section('meta_title', $metaTitle)
@section('meta_description', __('cms::blog.posts'))
@section('robots', 'index, follow')
@section('canonical', url()->current())

@section('content')
<!-- ========== Breadcrumb Section Start ========== -->
<div class="py-12">
    <div class="container">
        <div class="breadcrumb">
            <ul>
                <li>
                    <a href="{{ url('/') }}">
                        <span><i class="hgi hgi-stroke hgi-home-01 text-[20px]"></i></span>
                        {{ __('catalog::catalog.home') ?: 'Home' }}
                    </a>
                </li>
                <li class="text-light-disabled-text">&#8226;</li>
                <li><span>{{ __('cms::blog.blog') }}</span></li>
            </ul>
        </div>
    </div>
</div>
<!-- ========== Breadcrumb Section End ========== -->

<!-- ========== Blog Grid Section Start ========== -->
<div class="pb-12">
    <div class="container">
        <div class="grid grid-cols-12 gap-6">
            <div class="xl:col-span-9 col-span-12">
                <form method="get" action="{{ route('storefront.blog.index') }}" id="blog-toolbar-form" class="flex items-center justify-between mb-12 wow animate__animated animate__fadeInUp" data-wow-delay="0.2s">
                    <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}">
                    <input type="hidden" name="tag" value="{{ $filters['tag'] ?? '' }}">
                    <input type="hidden" name="search" value="{{ $filters['search'] ?? '' }}">
                    <input type="hidden" name="view" value="{{ $viewMode ?? 'grid' }}">
                    <div class="flex items-center gap-x-4">
                        <a href="{{ route('storefront.blog.index', array_merge($filters ?? [], ['view' => 'list'])) }}" class="w-10 h-10 rounded-full inline-flex items-center justify-center {{ ($viewMode ?? 'grid') === 'list' ? 'btn-primary' : 'btn btn-default outline shadow-none' }} cursor-pointer" title="{{ __('cms::blog.list_view') }}">
                            <span class="inline-flex items-center justify-center">
                                <i class="hgi hgi-stroke hgi-left-to-right-list-bullet text-2xl leading-6 {{ ($viewMode ?? 'grid') === 'list' ? 'text-white' : 'text-light-primary-text' }}"></i>
                            </span>
                        </a>
                        <a href="{{ route('storefront.blog.index', array_merge($filters ?? [], ['view' => 'grid'])) }}" class="w-10 h-10 rounded-full inline-flex items-center justify-center {{ ($viewMode ?? 'grid') === 'grid' ? 'btn-primary' : 'btn btn-default outline shadow-none' }} cursor-pointer" title="{{ __('cms::blog.grid_view') }}">
                            <span class="inline-flex items-center justify-center">
                                <i class="hgi hgi-stroke hgi-more-01 text-2xl leading-6 {{ ($viewMode ?? 'grid') === 'grid' ? 'text-white' : 'text-light-primary-text' }}"></i>
                            </span>
                        </a>
                    </div>
                    <div class="relative min-w-[140px]">
                        <select name="sort" id="blog-sorting" class="filter-select label" onchange="this.form.submit()">
                            <option value="newest" {{ ($filters['sort'] ?? 'newest') === 'newest' ? 'selected' : '' }}>{{ __('cms::blog.newest_first') ?: 'Newest First' }}</option>
                            <option value="oldest" {{ ($filters['sort'] ?? '') === 'oldest' ? 'selected' : '' }}>{{ __('cms::blog.oldest_first') ?: 'Oldest First' }}</option>
                            <option value="most-viewed" {{ ($filters['sort'] ?? '') === 'most-viewed' ? 'selected' : '' }}>{{ __('cms::blog.most_viewed') ?: 'Most Viewed' }}</option>
                            <option value="a-z-order" {{ ($filters['sort'] ?? '') === 'a-z-order' ? 'selected' : '' }}>{{ __('cms::blog.a_z_order') ?: 'A-Z Order' }}</option>
                            <option value="z-a-order" {{ ($filters['sort'] ?? '') === 'z-a-order' ? 'selected' : '' }}>{{ __('cms::blog.z_a_order') ?: 'Z-A Order' }}</option>
                        </select>
                        <label for="blog-sorting" class="nice-select-label">{{ __('cms::blog.sorting') ?: 'Sorting' }}</label>
                    </div>
                </form>

                @if($posts->isEmpty())
                <p class="text-light-secondary-text py-12 text-center">{{ __('cms::blog.no_posts') }}</p>
                @else
                @if(($viewMode ?? 'grid') === 'list')
                <div class="grid grid-cols-1 gap-y-6 pb-12">
                    @foreach($posts as $index => $post)
                    <div class="col-span-1 wow animate__animated animate__fadeInUp" data-wow-delay="{{ '0.' . ($index + 2) }}s">
                        <div class="border border-gray-300 rounded-2xl p-6 hover:transform hover:translate-y-[-5px] hover:transition-all hover:ease-[cubic-bezier(0.02,0.01,0.47,1)] hover:duration-250 transition-all ease-[cubic-bezier(0.02,0.01,0.47,1)] duration-250 blog-single-item">
                            <div class="flex flex-col lg:flex-row gap-10">
                                <div class="w-full lg:max-w-[500px] h-[380px] blog-single-item-thumbnail">
                                    @if($post->featured_image)
                                    <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="rounded-2xl w-full h-full object-cover" />
                                    @else
                                    <div class="rounded-2xl w-full h-full bg-gray-200 flex items-center justify-center">
                                        <i class="hgi hgi-stroke hgi-image text-4xl text-gray-400"></i>
                                    </div>
                                    @endif
                                </div>
                                <div class="flex flex-col gap-y-6 flex-1">
                                    @if($post->categories->isNotEmpty())
                                    <span class="w-fit text-warning-dark bg-[rgba(255,193,7,0.16)] px-2 py-px inline-flex rounded-full text-xs leading-[18px] blog-single-item-category">{{ $post->categories->first()->name }}</span>
                                    @else
                                    <span class="w-fit text-warning-dark bg-[rgba(255,193,7,0.16)] px-2 py-px inline-flex rounded-full text-xs leading-[18px] blog-single-item-category">{{ __('cms::blog.blog') }}</span>
                                    @endif
                                    <div class="flex flex-col gap-y-3 md:flex-row divide-x-0 md:divide-x divide-[rgba(145,158,171,0.24)]">
                                        <p class="text-light-secondary-text text-sm leading-[22px] inline-flex items-center gap-x-2 pr-0 md:pr-3 blog-single-item-post-time">
                                            <span class="inline-flex items-center justify-center">
                                                <i class="hgi hgi-stroke hgi-calendar-03 text-base leading-4 text-light-secondary-text"></i>
                                            </span>
                                            <span>{{ $post->publish_at?->format('h:i A, d M Y') ?? $post->created_at->format('h:i A, d M Y') }}</span>
                                        </p>
                                        <p class="text-light-secondary-text text-sm leading-[22px] inline-flex items-center gap-x-2 pl-0 md:pl-3 blog-single-item-comment">
                                            <span class="inline-flex items-center justify-center">
                                                <i class="hgi hgi-stroke hgi-chatting-01 text-base leading-4 text-light-secondary-text"></i>
                                            </span>
                                            <span>{{ $post->view_count }}</span>
                                        </p>
                                    </div>
                                    <div>
                                        <a href="{{ route('storefront.url', ['path' => 'blog/' . $post->slug]) }}">
                                            <h5 class="text-light-primary-text font-bold text-lg hover:text-primary transition-colors duration-300 ease-in-out cursor-pointer mb-3 blog-single-item-title">{{ $post->title }}</h5>
                                        </a>
                                        <p class="mb-5 line-clamp-6 blog-single-item-description text-light-secondary-text">{{ $post->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($post->content ?? ''), 320) }}</p>
                                        <a href="{{ route('storefront.url', ['path' => 'blog/' . $post->slug]) }}" class="btn btn-primary btn-large rounded-[60px] group py-2 pl-6 pr-3 gap-x-[18px]">
                                            {{ __('cms::blog.read_more') }}
                                            <span class="size-8 bg-white inline-flex items-center justify-center rounded-full rotate-[-40deg] transform group-hover:rotate-0 transition-all duration-300">
                                                <i class="hgi hgi-stroke hgi-arrow-right-02 text-xl text-primary-darker"></i>
                                            </span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
                @else
                <div class="grid 2xl:grid-cols-3 xl:grid-cols-2 grid-cols-12 gap-6 pb-12">
                    @foreach($posts as $index => $post)
                    <div class="2xl:col-span-1 xl:col-span-1 md:col-span-6 col-span-12 wow animate__animated animate__fadeInUp" data-wow-delay="{{ '0.' . ($index + 2) }}s">
                        <div class="border border-gray-300 rounded-2xl p-6 hover:transform hover:translate-y-[-5px] hover:transition-all hover:ease-[cubic-bezier(0.02,0.01,0.47,1)] hover:duration-250 transition-all ease-[cubic-bezier(0.02,0.01,0.47,1)] duration-250">
                            <div class="mb-6 2xl:max-w-[340px] h-[250px]">
                                @if($post->featured_image)
                                <img src="{{ $post->featured_image }}" alt="{{ $post->title }}" class="rounded-2xl w-full h-full object-cover" />
                                @else
                                <div class="rounded-2xl w-full h-full bg-gray-200 flex items-center justify-center">
                                    <i class="hgi hgi-stroke hgi-image text-4xl text-gray-400"></i>
                                </div>
                                @endif
                            </div>
                            <div class="mb-4">
                                @if($post->categories->isNotEmpty())
                                <span class="text-warning-dark bg-[rgba(255,193,7,0.16)] px-2 py-px inline-flex rounded-full text-xs leading-[18px]">{{ $post->categories->first()->name }}</span>
                                @else
                                <span class="text-warning-dark bg-[rgba(255,193,7,0.16)] px-2 py-px inline-flex rounded-full text-xs leading-[18px]">{{ __('cms::blog.blog') }}</span>
                                @endif
                            </div>
                            <div class="flex flex-col lg:flex-row divide-x-0 lg:divide-x divide-[rgba(145,158,171,0.24)] items-start justify-start lg:gap-y-0 gap-y-4">
                                <p class="text-light-secondary-text text-sm leading-[22px] inline-flex items-center gap-x-2 lg:pr-4 pr-0">
                                    <span class="inline-flex items-center justify-center">
                                        <i class="hgi hgi-stroke hgi-calendar-03 text-base leading-4 text-light-secondary-text"></i>
                                    </span>
                                    <span>{{ $post->publish_at?->format('h:i A, d M Y') ?? $post->created_at->format('h:i A, d M Y') }}</span>
                                </p>
                                <p class="text-light-secondary-text text-sm leading-[22px] inline-flex items-center gap-x-2 pl-0 lg:pl-4">
                                    <span class="inline-flex items-center justify-center">
                                        <i class="hgi hgi-stroke hgi-chatting-01 text-base leading-4 text-light-secondary-text"></i>
                                    </span>
                                    <span>{{ $post->view_count }}</span>
                                </p>
                            </div>
                            <a href="{{ route('storefront.url', ['path' => 'blog/' . $post->slug]) }}">
                                <h6 class="mt-4 mb-3 font-bold text-lg hover:text-primary text-light-primary-text">{{ $post->title }}</h6>
                            </a>
                            <p class="mb-4 text-light-secondary-text line-clamp-2">{{ $post->excerpt ?? \Illuminate\Support\Str::limit(strip_tags($post->content ?? ''), 120) }}</p>
                            <a href="{{ route('storefront.url', ['path' => 'blog/' . $post->slug]) }}" class="btn btn-primary btn-large rounded-[60px] group py-2 pl-6 pr-3 gap-x-[18px]">
                                {{ __('cms::blog.read_more') }}
                                <span class="size-8 bg-white inline-flex items-center justify-center rounded-full rotate-[-40deg] transform group-hover:rotate-0 transition-all duration-300">
                                    <i class="hgi hgi-stroke hgi-arrow-right-02 text-xl text-primary-darker"></i>
                                </span>
                            </a>
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif

                @if($posts->hasPages())
                <div class="flex justify-center">
                    {{ $posts->links('theme::pagination.blog') }}
                </div>
                @endif
                @endif
            </div>
            <div class="xl:col-span-3 col-span-12">
                <div class="sticky top-4">
                    @include('theme::partials.blog-sidebar-filter')
                </div>
            </div>
        </div>
    </div>
</div>
<!-- ========== Blog Grid Section End ========== -->
@endsection
