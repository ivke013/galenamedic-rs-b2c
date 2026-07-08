@php
    $product = $product ?? null;
    $store = $store ?? (function_exists('currentStore') ? currentStore() : null);
    if (!$product || !$store) return;
@endphp
<div class="mt-8 pt-8 border-t border-gray-100" id="review-form-wrapper">
    <h3 class="text-base font-semibold text-gray-900 mb-4">{{ __('reviews::reviews.write_review') }}</h3>
    <div id="review-form-message" class="mb-4 hidden" role="alert"></div>
    @if(session('review_submit_success'))
        <p class="text-green-600 text-sm mb-4">{{ session('review_submit_success') }}</p>
    @endif
    @if(session('review_vote_success'))
        <p class="text-green-600 text-sm mb-4">{{ session('review_vote_success') }}</p>
    @endif
    @if(session('review_vote_message'))
        <p class="text-amber-600 text-sm mb-4">{{ session('review_vote_message') }}</p>
    @endif
    <form action="{{ route('storefront.reviews.store') }}" method="POST" class="space-y-4" id="review-submit-form">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <input type="hidden" name="store_id" value="{{ $store->id }}">
        <div class="hidden" aria-hidden="true"><label for="review_website_url">Leave empty</label><input type="text" name="website_url" id="review_website_url" value="" tabindex="-1" autocomplete="off"></div>

        <div>
            <span class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.rating') }} <span class="text-red-500">*</span></span>
            <input type="hidden" name="rating" id="review_rating" value="{{ old('rating', '') }}" required>
            <div class="review-rating-stars flex gap-0.5 mt-1" role="group" aria-label="{{ __('reviews::reviews.rating') }}">
                @for($i = 1; $i <= 5; $i++)
                    <button type="button" class="review-star p-0.5 rounded focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-1" data-rating="{{ $i }}" aria-label="{{ $i }} {{ __('reviews::reviews.rating') }}">
                        <svg class="w-8 h-8 review-star-svg transition-colors" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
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

        @guest
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="review_guest_name" class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.guest_name_required') }}</label>
                <input type="text" name="guest_name" id="review_guest_name" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" value="{{ old('guest_name') }}" required maxlength="255">
                @error('guest_name')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="review_guest_email" class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.guest_email_required') }}</label>
                <input type="email" name="guest_email" id="review_guest_email" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" value="{{ old('guest_email') }}" required>
                @error('guest_email')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        @endguest

        <div>
            <label for="review_title" class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.review_title_optional', [], 'Title (optional)') }}</label>
            <input type="text" name="title" id="review_title" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" value="{{ old('title') }}" maxlength="255">
            @error('title')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="review_body" class="block text-sm font-medium text-gray-700 mb-1">{{ __('reviews::reviews.body_required') }} <span class="text-red-500">*</span></label>
            <textarea name="body" id="review_body" class="w-full border border-gray-200 rounded-xl px-3 py-2 text-sm focus:border-teal-500 focus:ring-1 focus:ring-teal-500" rows="4" required minlength="10" maxlength="5000">{{ old('body') }}</textarea>
            @error('body')<p class="text-red-600 text-xs mt-1">{{ $message }}</p>@enderror
        </div>

        <button type="submit" id="review-submit-btn" class="px-5 py-2.5 bg-teal-500 text-white rounded-xl text-sm font-medium hover:bg-teal-600 transition-colors focus:outline-none focus:ring-2 focus:ring-teal-500 focus:ring-offset-2 disabled:opacity-60 disabled:cursor-not-allowed">{{ __('reviews::reviews.write_review') }}</button>
    </form>
</div>
<script>
(function() {
    var form = document.getElementById('review-submit-form');
    var messageEl = document.getElementById('review-form-message');
    var submitBtn = document.getElementById('review-submit-btn');
    if (!form || !messageEl) return;

    function showMessage(text, isError) {
        messageEl.textContent = text;
        messageEl.className = 'mb-4 p-3 rounded-xl text-sm ' + (isError ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-green-50 text-green-700 border border-green-200');
        messageEl.classList.remove('hidden');
    }
    function hideMessage() {
        messageEl.classList.add('hidden');
        messageEl.textContent = '';
    }

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        hideMessage();
        submitBtn.disabled = true;

        var formData = new FormData(form);
        var url = form.getAttribute('action');

        fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'same-origin'
        })
        .then(function(res) {
            return res.json().then(function(data) {
                return { ok: res.ok, status: res.status, data: data };
            }).catch(function() {
                return { ok: res.ok, status: res.status, data: { message: res.statusText } };
            });
        })
        .then(function(result) {
            if (result.ok) {
                showMessage(result.data.message || '{{ __("reviews::reviews.submit_success") }}', false);
                form.reset();
                var ratingInput = document.getElementById('review_rating');
                if (ratingInput) ratingInput.value = '';
                var stars = document.querySelectorAll('.review-star-svg');
                stars.forEach(function(svg) {
                    svg.classList.add('text-gray-200');
                    svg.classList.remove('text-amber-400');
                });
            } else {
                var msg = result.data.message || '{{ __("reviews::reviews.error_submit") }}';
                if (result.data.errors) {
                    var first = Object.keys(result.data.errors)[0];
                    if (first && result.data.errors[first][0]) msg = result.data.errors[first][0];
                }
                showMessage(msg, true);
            }
        })
        .catch(function() {
            showMessage('{{ __("reviews::reviews.error_submit") }}', true);
        })
        .finally(function() {
            submitBtn.disabled = false;
        });
    });
})();
</script>
