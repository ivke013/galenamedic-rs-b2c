@if ($paginator->hasPages())
<div class="grid grid-cols-12 wow animate__animated animate__fadeInUp" data-wow-delay="0.2s">
    <div class="col-span-12">
        <ul class="flex items-center justify-center gap-x-1.5 blog-pagination">
            @if ($paginator->onFirstPage())
            <li class="group blog-pagination-item">
                <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white border border-gray-300 opacity-60 cursor-not-allowed">
                    <i class="hgi hgi-stroke hgi-arrow-left-01 text-[20px] leading-5 text-light-primary-text"></i>
                </span>
            </li>
            @else
            <li class="group blog-pagination-item">
                <a href="{{ $paginator->previousPageUrl() }}" class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white cursor-pointer border border-gray-300 group-hover:font-semibold group-hover:border-primary group-hover:bg-[rgba(0,171,85,0.08)] transition-colors duration-300 ease-in-out">
                    <i class="hgi hgi-stroke hgi-arrow-left-01 text-[20px] group-hover:font-semibold leading-5 text-light-primary-text group-hover:text-primary"></i>
                </a>
            </li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                <li class="blog-pagination-item">
                    <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white border border-gray-300">{{ $element }}</span>
                </li>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                        <li class="blog-pagination-item">
                            <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] active">{{ $page }}</span>
                        </li>
                        @else
                        <li class="group blog-pagination-item">
                            <a href="{{ $url }}" class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] text-base leading-6 text-light-primary-text group-hover:text-primary group-hover:font-semibold bg-white cursor-pointer border border-gray-300 group-hover:border-primary group-hover:bg-[rgba(0,171,85,0.08)] transition-colors duration-300 ease-in-out">{{ $page }}</a>
                        </li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
            <li class="group blog-pagination-item">
                <a href="{{ $paginator->nextPageUrl() }}" class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white cursor-pointer border border-gray-300 group-hover:font-semibold group-hover:border-primary group-hover:bg-[rgba(0,171,85,0.08)] transition-colors duration-300 ease-in-out">
                    <i class="hgi hgi-stroke hgi-arrow-right-01 text-[20px] leading-5 group-hover:font-semibold text-light-primary-text group-hover:text-primary"></i>
                </a>
            </li>
            @else
            <li class="blog-pagination-item">
                <span class="inline-flex items-center justify-center md:size-10 size-9 rounded-[50px] bg-white border border-gray-300 opacity-60 cursor-not-allowed">
                    <i class="hgi hgi-stroke hgi-arrow-right-01 text-[20px] leading-5 text-light-primary-text"></i>
                </span>
            </li>
            @endif
        </ul>
    </div>
</div>
@endif
