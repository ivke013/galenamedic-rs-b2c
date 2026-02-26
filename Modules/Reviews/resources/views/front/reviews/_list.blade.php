@php
    $reviews = $reviews ?? $productReviews ?? collect();
    $productId = $productId ?? $product->id ?? 0;
    $storeId = $storeId ?? (function_exists('currentStore') ? currentStore()?->id : 0);
    $sort = $sort ?? 'newest';
@endphp
<div id="product-reviews-list" class="space-y-5" data-msg-thanks="{{ e(__('reviews::reviews.vote_thanks')) }}" data-msg-error="{{ e(__('reviews::reviews.error_submit')) }}" data-msg-session="{{ e(__('reviews::reviews.session_expired_vote')) }}" data-label-verified="{{ e(__('reviews::reviews.verified_purchase')) }}" data-label-helpful="{{ e(__('reviews::reviews.helpful')) }}" data-label-not-helpful="{{ e(__('reviews::reviews.not_helpful')) }}" data-label-helpful-question="{{ e(__('reviews::reviews.helpful_question_desc')) }}" data-no-reviews="{{ e(__('reviews::reviews.no_reviews_yet')) }}">
    @forelse($reviews as $review)
        <article class="product-review-card rounded-xl border border-gray-100 bg-white p-5 shadow-sm transition-shadow hover:shadow-md" data-review-id="{{ $review->id }}">
            <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                <div class="flex items-center gap-2 flex-wrap">
                    <div class="flex text-amber-400" aria-label="{{ $review->rating }} {{ __('reviews::reviews.rating') }}">
                        @for($i = 1; $i <= 5; $i++)
                            <svg class="w-4 h-4 {{ $i <= $review->rating ? 'text-amber-400' : 'text-gray-200' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        @endfor
                    </div>
                    @if($review->is_verified_purchase)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-medium bg-teal-50 text-teal-800 border border-teal-200/80">{{ __('reviews::reviews.verified_purchase') }}</span>
                    @endif
                </div>
                <span class="text-xs text-gray-500">{{ $review->created_at?->format('d.m.Y') }}</span>
            </div>
            @if($review->title)
                <h3 class="text-base font-semibold text-gray-900 mb-1">{{ $review->title }}</h3>
            @endif
            <div class="text-gray-600 text-sm whitespace-pre-line">{{ $review->body }}</div>
            <p class="mt-2 text-xs text-gray-500 flex flex-wrap items-center gap-1.5">
                {{ $review->display_name }}
                @if($review->is_verified_purchase)
                    <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded text-[11px] font-medium bg-teal-50 text-teal-700 border border-teal-200/60" aria-label="{{ __('reviews::reviews.verified_purchase') }}">✔ {{ __('reviews::reviews.verified_purchase') }}</span>
                @endif
            </p>
            <div class="mt-3 flex items-center gap-2 flex-wrap align-middle review-vote-row">
                @php
                    $helpfulNum = (int) ($review->helpful_count ?? 0);
                    $notHelpfulNum = (int) ($review->not_helpful_count ?? 0);
                @endphp
                <span class="text-xs text-gray-500">{{ __('reviews::reviews.helpful_question_desc') }}</span>
                <form action="{{ e(route('storefront.reviews.vote', $review)) }}" method="POST" class="review-vote-form inline" data-review-id="{{ $review->id }}">
                    @csrf
                    <input type="hidden" name="vote" value="helpful">
                    <button type="submit" class="text-xs text-teal-600 hover:underline">{{ __('reviews::reviews.helpful') }}</button>
                </form>
                <span class="text-gray-300">|</span>
                <form action="{{ e(route('storefront.reviews.vote', $review)) }}" method="POST" class="review-vote-form inline" data-review-id="{{ $review->id }}">
                    @csrf
                    <input type="hidden" name="vote" value="not_helpful">
                    <button type="submit" class="text-xs text-gray-500 hover:underline">{{ __('reviews::reviews.not_helpful') }}</button>
                </form>
                <span class="review-vote-counts text-xs text-gray-500 ml-1" data-review-id="{{ $review->id }}">
                    ( <span class="review-helpful-count">{{ $helpfulNum }}</span> {{ __('reviews::reviews.helpful') }}, <span class="review-not-helpful-count">{{ $notHelpfulNum }}</span> {{ __('reviews::reviews.not_helpful') }} )
                </span>
                <span class="review-vote-done text-xs text-green-600 font-medium hidden ml-1" data-review-id="{{ $review->id }}"></span>
            </div>
        </article>
    @empty
        <p class="text-gray-500 text-sm">{{ __('reviews::reviews.no_reviews_yet') }}</p>
    @endforelse
</div>
@if($reviews instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $reviews->hasPages())
    <div class="mt-4">
        {{ $reviews->withQueryString()->links() }}
    </div>
@endif
