@extends('account.layout')

@section('breadcrumb_current', __('storefront::storefront.account_reviews'))

@section('account_content')

<div class="flex flex-col gap-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-y-4 pb-2">
        <h3 class="font-bold font-urbanist text-light-primary-text text-2xl lg:text-[32px]">
            {{ __('storefront::storefront.account_reviews') }}
        </h3>
        @if($reviews->total() > 0)
        <p class="text-sm text-light-secondary-text">
            {{ $reviews->total() }} {{ $reviews->total() === 1 ? __('reviews::reviews.reviews') : __('reviews::reviews.reviews_count') }}
        </p>
        @endif
    </div>

    @if($reviews->isEmpty())
    <div class="border border-gray-300 rounded-2xl p-10 text-center">
        <span class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 text-gray-400 mb-4">
            <i class="hgi hgi-stroke hgi-star text-3xl"></i>
        </span>
        <p class="text-light-secondary-text text-base mb-6">{{ __('storefront::storefront.account_reviews_empty') }}</p>
        <a href="{{ url('/') }}" class="btn btn-primary btn-medium rounded-[80px]">{{ __('storefront::storefront.continue_shopping') }}</a>
    </div>
    @else
    <div class="space-y-4">
        @foreach($reviews as $review)
        @php
            $product = $review->product;
            $productUrl = $product && $product->getStorefrontPath() ? url('/' . ltrim($product->getStorefrontPath(), '/')) : '#';
            $productName = $product ? $product->getName() : __('reviews::reviews.product');
            $imageUrl = $product ? $product->getImageUrl() : null;
            $statusApproved = \Modules\Reviews\App\Models\ProductReview::STATUS_APPROVED;
            $statusRejected = \Modules\Reviews\App\Models\ProductReview::STATUS_REJECTED;
            $statusLabel = $review->status === $statusApproved ? __('reviews::reviews.approved') : ($review->status === $statusRejected ? __('reviews::reviews.rejected') : __('reviews::reviews.pending'));
            $statusClass = $review->status === $statusApproved ? 'bg-green-50 text-green-800 border-green-200' : ($review->status === $statusRejected ? 'bg-red-50 text-red-800 border-red-200' : 'bg-amber-50 text-amber-800 border-amber-200');
        @endphp
        <article class="border border-gray-300 rounded-2xl overflow-hidden bg-white hover:shadow-md transition-shadow duration-200">
            <div class="p-5 flex flex-col md:flex-row gap-5">
                @if($product)
                <a href="{{ $productUrl }}" class="flex-shrink-0 w-full md:w-28 h-28 rounded-xl bg-gray-100 overflow-hidden block">
                    @if($imageUrl)
                    <img src="{{ $imageUrl }}" alt="{{ $productName }}" class="w-full h-full object-cover">
                    @else
                    <div class="w-full h-full flex items-center justify-center text-light-disabled-text text-sm"><i class="hgi hgi-stroke hgi-image-01 text-2xl"></i></div>
                    @endif
                </a>
                @endif
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-start justify-between gap-2 mb-2">
                        <div class="flex flex-wrap items-center gap-2">
                            @if($product)
                            <a href="{{ $productUrl }}" class="font-semibold text-light-primary-text hover:text-primary transition-colors text-base md:text-lg">
                                {{ $productName }}
                            </a>
                            @else
                            <span class="font-semibold text-light-primary-text text-base">{{ $productName }}</span>
                            @endif
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border {{ $statusClass }}">
                                {{ $statusLabel }}
                            </span>
                        </div>
                        <time class="text-xs text-light-disabled-text whitespace-nowrap" datetime="{{ $review->created_at?->toIso8601String() }}">
                            {{ $review->created_at?->format('d.m.Y') }}
                        </time>
                    </div>
                    <div class="flex text-amber-400 mb-1.5" aria-label="{{ $review->rating }} {{ __('reviews::reviews.rating') }}">
                        @for($i = 1; $i <= 5; $i++)
                        <svg class="w-4 h-4 {{ $i <= $review->rating ? 'text-amber-400' : 'text-gray-200' }}" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                        @endfor
                    </div>
                    @if($review->title)
                    <h4 class="text-base font-semibold text-gray-900 mb-1">{{ $review->title }}</h4>
                    @endif
                    <p class="text-sm text-light-secondary-text whitespace-pre-line line-clamp-3">{{ Str::limit($review->body, 200) }}</p>
                    @if($product)
                    <a href="{{ $productUrl }}" class="inline-flex items-center gap-1 mt-3 text-sm font-medium text-primary hover:underline">
                        {{ __('storefront::storefront.account_reviews_view_product') }}
                        <i class="hgi hgi-stroke hgi-arrow-right-01 text-base"></i>
                    </a>
                    @endif
                </div>
            </div>
        </article>
        @endforeach
    </div>

    @if($reviews->hasPages())
    <div class="mt-6 flex justify-center">
        {{ $reviews->withQueryString()->links() }}
    </div>
    @endif
    @endif
</div>
@endsection
