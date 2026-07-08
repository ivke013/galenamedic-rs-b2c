@php
    $aggregate = $productReviewAggregate ?? null;
    $reviewsCount = $aggregate ? (int) $aggregate->reviews_count : 0;
    $avgRating = $aggregate ? (float) $aggregate->avg_rating : 0;
    $ratingPct = min(100, round($avgRating / 5 * 100));
@endphp
<div class="grid grid-cols-12 md:divide-x divide-y md:divide-y-0 divide-gray-300 rating-overview">
    <div class="md:col-span-4 col-span-12 flex items-center justify-center py-6 md:py-0">
        <div class="rating-heading space-y-2 text-center">
            <p class="font-semibold text-light-primary-text">{{ __('reviews::reviews.average_rating') }}</p>
            <div class="text-error font-bold text-[32px] lg:text-5xl leading-[42px] lg:leading-16" role="presentation">{{ $avgRating == (int) $avgRating ? (int) $avgRating : number_format($avgRating, 1) }}/5</div>
            <div class="rating-section flex items-center justify-center">
                <div class="bg-[url('../images/star-icon.png')] w-[90px] h-4.5 bg-repeat-x overflow-hidden bg-position-[0_0]">
                    <div style="width: {{ $ratingPct }}%" class="bg-[url('../images/star-icon.png')] h-4.5 bg-repeat-x bg-position-[0_-18px]"></div>
                </div>
            </div>
            <p>({{ number_format($reviewsCount) }} {{ __('reviews::reviews.reviews_count') }})</p>
        </div>
    </div>
    <div class="md:col-span-4 col-span-12 p-6 flex items-center justify-center">
        <div class="list-rating space-y-6 w-full">
            @foreach([5,4,3,2,1] as $r)
                @php
                    $cnt = ($reviewsCount > 0 && $aggregate) ? (int) ($aggregate->{"rating_{$r}_count"} ?? 0) : 0;
                    $pct = $reviewsCount > 0 ? round($cnt / $reviewsCount * 100) : 0;
                @endphp
                <div class="flex gap-x-4 items-center">
                    <span class="font-semibold text-light-primary-text min-w-[60px]">{{ $r }} {{ __('reviews::reviews.star') }}</span>
                    <div class="progress w-full flex-1 h-1.5 bg-[rgba(145,158,171,0.24)] rounded-[50px] overflow-hidden">
                        <div style="width: {{ $pct }}%" class="progress-bar h-full bg-primary rounded-[50px]"></div>
                    </div>
                    <span class="min-w-[50px] text-right">{{ number_format($cnt) }}</span>
                </div>
            @endforeach
        </div>
    </div>
    <div class="md:col-span-4 col-span-12 flex items-center justify-center py-6 md:py-0">
        <a href="#comment-forms" class="btn btn-primary outline btn-large rounded-[100px]">{{ __('reviews::reviews.write_review') }}</a>
    </div>
</div>
