{{-- Blog sidebar: search, categories (checkboxes), Popular Tags, Recent Posts --}}
<div class="flex flex-col gap-y-6">
    <form method="get" action="{{ route('storefront.blog.index') }}" class="hidden lg:block">
        <input type="hidden" name="view" value="{{ $filters['view'] ?? 'grid' }}">
        <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}">
        <input type="hidden" name="tag" value="{{ $filters['tag'] ?? '' }}">
        <input type="hidden" name="sort" value="{{ $filters['sort'] ?? 'newest' }}">
        <div class="input-group medium pl-4 py-4 pr-2.5 rounded-[100px] flex-1 relative">
            <div class="input-group-addon inline-flex items-center justify-center leading-6" data-align="inline-start">
                <span class="inline-flex items-center justify-center">
                    <i class="hgi hgi-stroke hgi-search-01 text-2xl leading-6 text-light-primary-text"></i>
                </span>
            </div>
            <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control" id="blog-sidebar-search" placeholder="" aria-label="{{ __('cms::cms.search') }}" />
        </div>
        <button type="submit" class="sr-only">{{ __('cms::cms.search') }}</button>
    </form>

    {{-- Categories (checkboxes, Clear All) --}}
    <div class="border border-gray-300 rounded-2xl category">
        <div class="px-6 py-4 bg-gray-200 rounded-t-2xl sidebar-title">
            <div class="flex items-center justify-between">
                <h5 class="text-light-primary-text">{{ __('cms::blog.categories') }}</h5>
                <a href="{{ route('storefront.blog.index', ['view' => $filters['view'] ?? 'grid']) }}" class="text-primary text-base leading-[26px] font-semibold hover:underline">{{ __('cms::blog.clear_all') }}</a>
            </div>
        </div>
        <div class="category-content-list p-6">
            <div class="max-h-[170px] overflow-y-auto pr-2.5 category-scroll">
                <ul class="flex flex-col gap-y-2">
                    @foreach($categories as $c)
                    @php $isActive = ($filters['category'] ?? '') === $c->slug; @endphp
                    <li class="widget-category-content-list-items">
                        <a href="{{ route('storefront.blog.index', array_merge($filters ?? [], ['category' => $c->slug, 'view' => $filters['view'] ?? 'grid'])) }}" class="group flex items-center justify-between w-full cursor-pointer">
                            <span class="flex items-center gap-x-2">
                                <span class="flex items-center justify-center w-9 h-9 bg-transparent rounded-full group-hover:bg-[#919EAB]/8 transition-colors duration-300 ease-in-out {{ $isActive ? 'bg-[#00AB55]/8' : '' }}">
                                    <span class="relative inline-flex w-5 h-5 items-center justify-center">
                                        <span class="block w-full h-full border-2 rounded-sm bg-white transition-all duration-300 ease-in-out {{ $isActive ? 'border-none bg-primary' : 'border-gray-300' }}"></span>
                                        @if($isActive)
                                        <span class="absolute inset-0 inline-flex items-center justify-center text-white">
                                            <i class="hgi hgi-stroke hgi-tick-02 text-[18px] leading-[18px]"></i>
                                        </span>
                                        @endif
                                    </span>
                                </span>
                                <span class="text-light-primary-text group-hover:text-primary transition-colors duration-300 ease-in-out">{{ $c->name }}</span>
                            </span>
                            <span class="group-hover:text-primary transition-colors duration-300 ease-in-out">({{ $c->posts_count }})</span>
                        </a>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    {{-- Popular Tags --}}
    @if(isset($tags) && $tags->isNotEmpty())
    <div class="border border-gray-300 rounded-2xl category">
        <div class="px-6 py-4 bg-gray-200 rounded-t-2xl sidebar-title">
            <h5 class="text-light-primary-text">{{ __('cms::blog.popular_tags') }}</h5>
        </div>
        <div class="popular-tags-content p-6">
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ route('storefront.blog.index', ['view' => $filters['view'] ?? 'grid']) }}" class="btn btn-default outline text-sm leading-[22px] font-normal py-1 px-3 rounded-[50px] cursor-pointer shadow-none {{ empty($filters['tag'] ?? '') ? '!border-primary !text-primary' : '' }}">{{ __('cms::blog.all_tags') }}</a>
                @foreach($tags as $t)
                <a href="{{ route('storefront.blog.index', array_merge($filters ?? [], ['tag' => $t->slug, 'view' => $filters['view'] ?? 'grid'])) }}" class="btn btn-default outline text-sm leading-[22px] font-normal py-1 px-3 rounded-[50px] cursor-pointer shadow-none {{ ($filters['tag'] ?? '') === $t->slug ? '!border-primary !text-primary' : '' }}">{{ $t->name }}</a>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    {{-- Recent Posts --}}
    @if(isset($recentPosts) && $recentPosts->isNotEmpty())
    <div class="border border-gray-300 rounded-2xl category">
        <div class="px-6 py-4 bg-gray-200 rounded-t-2xl sidebar-title">
            <h5 class="text-light-primary-text">{{ __('cms::blog.recent_posts') }}</h5>
        </div>
        <div class="recent-posts-content p-6">
            <div class="flex flex-col divide-y divide-gray-300">
                @foreach($recentPosts as $rp)
                <div class="py-4 first:pt-0 last:pb-0">
                    <div class="p-4 border border-gray-300 rounded-2xl single-blog-post">
                        <div class="flex items-center flex-row xl:flex-col 2xl:flex-row gap-3">
                            <div class="min-w-[88px] w-[88px] h-[88px] rounded-lg single-blog-post-thumbnail flex-shrink-0 overflow-hidden">
                                @php $imgUrl = $rp->featured_image ? (str_starts_with($rp->featured_image, 'http') ? $rp->featured_image : asset($rp->featured_image)) : current_theme_asset_url('assets/images/home-3/hot-sauce-bg.jpg'); @endphp
                                <img src="{{ $imgUrl }}" alt="{{ $rp->title }}" class="h-full w-full object-cover rounded-lg" loading="lazy" />
                            </div>
                            <div class="flex flex-col gap-y-2 flex-1 min-w-0 single-blog-post-content">
                                <a href="{{ route('storefront.url', ['path' => 'blog/' . $rp->slug]) }}" class="text-sm leading-[22px] text-light-primary-text font-medium cursor-pointer hover:text-primary transition-colors duration-300 ease-in-out single-blog-post-content-title line-clamp-2">{{ $rp->title }}</a>
                                @if($rp->categories->isNotEmpty())
                                <span class="w-fit text-success-dark bg-[rgba(84,214,44,0.16)] px-2 py-px inline-flex rounded-full text-xs leading-[18px] single-blog-post-content-category-name">{{ $rp->categories->first()->name }}</span>
                                @endif
                                <div class="flex flex-col gap-y-1 md:flex-row divide-x-0 md:divide-x divide-[rgba(145,158,171,0.24)] single-blog-post-content-post-time text-xs">
                                    <p class="inline-flex items-center gap-x-2 pr-0 md:pr-3">
                                        <i class="hgi hgi-stroke hgi-calendar-03 text-base leading-4"></i>
                                        <span>{{ $rp->publish_at?->format('d M Y') ?? $rp->created_at->format('d M Y') }}</span>
                                    </p>
                                    <p class="inline-flex items-center gap-x-2 pl-0 md:pl-3">
                                        <i class="hgi hgi-stroke hgi-chatting-01 text-base leading-4"></i>
                                        <span>({{ $rp->view_count }})</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>
