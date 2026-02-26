@php
    $aggregate = $productReviewAggregate ?? null;
    $reviewsCount = $aggregate ? (int) $aggregate->reviews_count : 0;
    $avgRating = $aggregate ? (float) $aggregate->avg_rating : 0;
@endphp
<div class="reviews-summary flex flex-wrap items-center gap-4 mb-6">
    @if($reviewsCount > 0 && $aggregate)
        <a href="#product-reviews-section" class="flex items-center gap-2 rounded-lg p-1 -m-1 hover:bg-gray-50 transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500/30 focus:ring-offset-1" id="reviews-summary-link" aria-label="{{ __('reviews::reviews.scroll_to_reviews') }}">
            <div class="flex text-amber-400" aria-hidden="true">
                @for($i = 1; $i <= 5; $i++)
                    <svg class="w-5 h-5 {{ $i <= round($avgRating) ? 'text-amber-400' : 'text-gray-200' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                @endfor
            </div>
            <span class="font-semibold text-gray-900">{{ number_format($avgRating, 1) }}</span>
            <span class="text-gray-500 text-sm">({{ $reviewsCount }} {{ __('reviews::reviews.reviews') }})</span>
        </a>
        <div class="flex gap-2 items-center">
            @foreach([5,4,3,2,1] as $r)
                @php $cnt = $aggregate->{"rating_{$r}_count"} ?? 0; $pct = $reviewsCount > 0 ? round($cnt / $reviewsCount * 100) : 0; @endphp
                <div class="flex items-center gap-1.5" style="min-width: 100px;">
                    <span class="text-sm text-gray-600 w-4">{{ $r }}</span>
                    <div class="flex-1 h-2 bg-gray-100 rounded-full overflow-hidden">
                        <div class="h-full bg-amber-400 rounded-full" style="width: {{ $pct }}%;"></div>
                    </div>
                    <span class="text-xs text-gray-500 w-6">{{ $cnt }}</span>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-gray-500 text-sm">{{ __('reviews::reviews.no_reviews_yet') }}</p>
    @endif
</div>
