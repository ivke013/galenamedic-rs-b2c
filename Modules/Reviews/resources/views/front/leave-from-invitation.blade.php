@extends('reviews::layouts.master')

@section('content')
@php
    $product = $product ?? $invitation->product ?? null;
    $store = $store ?? $invitation->store ?? null;
    $token = $token ?? '';
    $successOnly = $success_only ?? false;
@endphp
@if($successOnly || session('review_submit_success'))
    <div class="max-w-xl mx-auto p-6">
        <div class="p-4 rounded-xl bg-green-50 text-green-800 border border-green-200">
            <p>{{ session('review_submit_success', __('reviews::reviews.submit_success')) }}</p>
        </div>
    </div>
@elseif(!$product || !$store)
    <p>{{ __('reviews::reviews.error_submit') }}</p>
@else
<div class="max-w-xl mx-auto p-6">
    <h1 class="text-xl font-semibold text-gray-900 mb-2">{{ __('reviews::reviews.write_review') }}</h1>
    <p class="text-sm text-gray-600 mb-6">{{ __('reviews::invitation.email_product', ['name' => $product->name], 'Product: :name') }}</p>

    @if(session('review_submit_success'))
        <div class="mb-6 p-4 rounded-xl bg-green-50 text-green-800 border border-green-200">
            <p>{{ session('review_submit_success') }}</p>
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 rounded-xl bg-red-50 text-red-800 border border-red-200">
            <p>{{ session('error') }}</p>
        </div>
    @endif

    @if(!session('review_submit_success'))
    <form action="{{ url('/review-invitation') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="invitation_token" value="{{ old('invitation_token', $token) }}">

        <div>
            <span class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.rating') }} <span class="text-red-500">*</span></span>
            <input type="hidden" name="rating" id="review_rating" value="{{ old('rating', '') }}" required>
            <div class="review-rating-stars flex gap-0.5 mt-1" role="group" aria-label="{{ __('reviews::reviews.rating') }}">
                @for($i = 1; $i <= 5; $i++)
                    <button type="button" class="review-star p-0.5 rounded focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-1" data-rating="{{ $i }}" aria-label="{{ $i }} {{ __('reviews::reviews.rating') }}">
                        <svg class="w-8 h-8 review-star-svg transition-colors text-gray-200" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                    </button>
                @endfor
            </div>
            @error('rating')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <script>
            (function() {
                var container = document.querySelector('.review-rating-stars');
                if (!container) return;
                var input = document.getElementById('review_rating');
                var stars = container.querySelectorAll('.review-star');
                var selected = input && input.value ? parseInt(input.value, 10) : 0;
                function updateStars(rate) {
                    selected = rate;
                    if (input) input.value = rate || '';
                    stars.forEach(function(btn, i) {
                        var val = i + 1;
                        var svg = btn.querySelector('.review-star-svg');
                        if (svg) {
                            svg.classList.toggle('text-amber-400', val <= rate);
                            svg.classList.toggle('text-gray-200', val > rate);
                        }
                    });
                }
                stars.forEach(function(btn) {
                    btn.addEventListener('click', function() { updateStars(parseInt(btn.getAttribute('data-rating'), 10)); });
                    btn.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); updateStars(parseInt(btn.getAttribute('data-rating'), 10)); }
                    });
                });
                updateStars(selected);
            })();
        </script>

        <div>
            <label for="review_title" class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.reviews') }} title (optional)</label>
            <input type="text" name="title" id="review_title" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" value="{{ old('title') }}" maxlength="255">
            @error('title')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="review_body" class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.body_required') }} <span class="text-red-500">*</span></label>
            <textarea name="body" id="review_body" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" rows="4" required minlength="{{ config('reviews.body_min_length', 10) }}" maxlength="{{ config('reviews.body_max_length', 5000) }}">{{ old('body') }}</textarea>
            @error('body')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="px-5 py-2.5 bg-teal-500 text-white rounded-xl text-sm font-medium hover:bg-teal-600 transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2">{{ __('reviews::reviews.write_review') }}</button>
    </form>
    @endif
</div>
@endif
@endsection
