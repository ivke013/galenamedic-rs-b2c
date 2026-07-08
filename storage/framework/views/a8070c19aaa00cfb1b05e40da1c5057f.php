<?php
    $product = $product ?? null;
    $store = $store ?? (function_exists('currentStore') ? currentStore() : null);
    if (!$product || !$store) return;
?>
<div id="comment-forms" class="comment-form-wrapper p-6 border-t border-gray-300 border-b">
    <div class="comment-respond md:border md:border-gray-300 md:rounded-3xl md:p-6">
        <div class="text-base font-semibold text-light-primary-text mb-6"><?php echo e(__('reviews::reviews.add_comment')); ?></div>
        <div id="review-form-message" class="mb-4 hidden" role="alert"></div>
        <?php if(session('review_submit_success')): ?>
        <p class="text-green-600 text-sm mb-4"><?php echo e(session('review_submit_success')); ?></p>
        <?php endif; ?>
        <?php if(session('review_vote_success')): ?>
        <p class="text-green-600 text-sm mb-4"><?php echo e(session('review_vote_success')); ?></p>
        <?php endif; ?>
        <?php if(session('review_vote_message')): ?>
        <p class="text-amber-600 text-sm mb-4"><?php echo e(session('review_vote_message')); ?></p>
        <?php endif; ?>
        <form id="review-submit-form" action="<?php echo e(route('storefront.reviews.store')); ?>" method="POST" class="comment-forms flex flex-col gap-y-6">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="product_id" value="<?php echo e($product->id); ?>">
        <input type="hidden" name="store_id" value="<?php echo e($store->id); ?>">
        <input type="hidden" name="rating" id="review_rating" value="<?php echo e(old('rating', '')); ?>" required>
        <div class="flex items-center gap-x-3 mb-6">
            <p class="text-light-primary-text font-medium"><?php echo e(__('reviews::reviews.rating')); ?> <span class="text-red-500">*</span></p>
            <div class="review-rating-stars flex items-center justify-center" role="group" aria-label="<?php echo e(__('reviews::reviews.rating')); ?>">
                <?php for($i = 1; $i <= 5; $i++): ?>
                <button type="button" class="review-star p-0.5 rounded focus:outline-none focus:ring-2 focus:ring-primary focus:ring-offset-1" data-rating="<?php echo e($i); ?>" aria-label="<?php echo e($i); ?> <?php echo e(__('reviews::reviews.rating')); ?>">
                    <svg class="w-6 h-6 review-star-svg transition-colors text-gray-200" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                </button>
                <?php endfor; ?>
            </div>
        </div>
            <div class="hidden" aria-hidden="true"><label for="review_website_url">Leave empty</label><input type="text" name="website_url" id="review_website_url" value="" tabindex="-1" autocomplete="off"></div>

            <div class="input-group medium rounded-[20px] px-3.5 resize-none">
                <textarea name="body" id="review_body" rows="4" class="peer form-control placeholder-transparent focus:placeholder-transparent border border-gray-300 rounded-[20px] w-full px-3.5 py-3 focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" placeholder="<?php echo e(__('reviews::reviews.body_required')); ?>" required minlength="10" maxlength="5000"><?php echo e(old('body')); ?></textarea>
                <label for="review_body" class="absolute left-[14px] top-6 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 peer-[:not(:placeholder-shown)]:left-[14px] bg-white px-1"><?php echo e(__('reviews::reviews.body_required')); ?> *</label>
            </div>
            <?php $__errorArgs = ['body'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-red-600 text-xs -mt-4"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            <div class="relative w-full">
                <input type="text" name="title" id="review_title" value="<?php echo e(old('title')); ?>" maxlength="255" class="peer form-control input-group medium rounded-[80px] px-3.5 py-3 border border-gray-300 w-full focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent placeholder-transparent" placeholder="<?php echo e(__('reviews::reviews.review_title_optional')); ?>" />
                <label for="review_title" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 peer-[:not(:placeholder-shown)]:left-[14px] bg-white px-1"><?php echo e(__('reviews::reviews.review_title_optional')); ?></label>
            </div>
            <?php $__errorArgs = ['title'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-red-600 text-xs -mt-4"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>

            <?php if(auth()->guard()->guest()): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="relative w-full">
                    <input type="text" name="guest_name" id="review_guest_name" value="<?php echo e(old('guest_name')); ?>" required maxlength="255" class="peer form-control input-group medium rounded-[80px] px-3.5 py-3 border border-gray-300 w-full focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent placeholder-transparent" placeholder="<?php echo e(__('reviews::reviews.guest_name_required')); ?>" />
                    <label for="review_guest_name" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 peer-[:not(:placeholder-shown)]:left-[14px] bg-white px-1"><?php echo e(__('reviews::reviews.guest_name_required')); ?> *</label>
                </div>
                <div class="relative w-full">
                    <input type="email" name="guest_email" id="review_guest_email" value="<?php echo e(old('guest_email')); ?>" required class="peer form-control input-group medium rounded-[80px] px-3.5 py-3 border border-gray-300 w-full focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent placeholder-transparent" placeholder="<?php echo e(__('reviews::reviews.guest_email_required')); ?>" />
                    <label for="review_guest_email" class="absolute left-[14px] top-1/2 -translate-y-1/2 text-xs leading-[18px] transition-all peer-placeholder-shown:text-light-disabled-text peer-focus:text-light-disabled-text peer-[:not(:placeholder-shown)]:text-[12px] peer-[:not(:placeholder-shown)]:top-0 peer-[:not(:placeholder-shown)]:left-[14px] bg-white px-1"><?php echo e(__('reviews::reviews.guest_email_required')); ?> *</label>
                </div>
            </div>
            <?php $__errorArgs = ['guest_name'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-red-600 text-xs -mt-4"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <?php $__errorArgs = ['guest_email'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?><p class="text-red-600 text-xs -mt-4"><?php echo e($message); ?></p><?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?>
            <?php endif; ?>

            <div class="flex md:justify-end justify-start gap-x-4">
                <button type="button" onclick="document.getElementById('review-submit-form').reset(); document.getElementById('review_rating').value=''; document.querySelectorAll('.review-star-svg').forEach(s=>{s.classList.add('text-gray-200');s.classList.remove('text-amber-400');});" class="btn btn-default outline btn-large rounded-[100px] w-[47%] md:w-auto py-[11px] shadow-none"><?php echo e(__('reviews::reviews.cancel')); ?></button>
                <button type="submit" id="review-submit-btn" class="btn btn-primary btn-large rounded-[100px] w-[47%] md:w-auto py-[11px]"><?php echo e(__('reviews::reviews.post_review')); ?></button>
            </div>
        </form>
    </div>
</div>
<script>
(function() {
    var form = document.getElementById('review-submit-form');
    var messageEl = document.getElementById('review-form-message');
    var submitBtn = document.getElementById('review-submit-btn');
    var ratingInput = document.getElementById('review_rating');
    if (!form || !messageEl) return;

    var stars = document.querySelectorAll('.review-star');
    var starSvgs = document.querySelectorAll('.review-star-svg');
    stars.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var r = parseInt(btn.getAttribute('data-rating'), 10);
            if (ratingInput) ratingInput.value = r;
            starSvgs.forEach(function(svg, i) {
                svg.classList.toggle('text-amber-400', i < r);
                svg.classList.toggle('text-gray-200', i >= r);
            });
        });
    });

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
        if (!ratingInput || !ratingInput.value) {
            showMessage('<?php echo e(__("reviews::reviews.rating_required")); ?>', true);
            return;
        }
        hideMessage();
        submitBtn.disabled = true;
        var formData = new FormData(form);

        fetch(form.action, {
            method: 'POST',
            body: formData,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(function(res) { return res.json().then(function(data) { return { ok: res.ok, data: data }; }).catch(function() { return { ok: res.ok, data: {} }; }); })
        .then(function(result) {
            if (result.ok) {
                showMessage(result.data.message || '<?php echo e(__("reviews::reviews.submit_success")); ?>', false);
                form.reset();
                if (ratingInput) ratingInput.value = '';
                starSvgs.forEach(function(svg) { svg.classList.add('text-gray-200'); svg.classList.remove('text-amber-400'); });
            } else {
                var msg = result.data.message || '<?php echo e(__("reviews::reviews.error_submit")); ?>';
                if (result.data.errors) {
                    var first = Object.keys(result.data.errors)[0];
                    if (first && result.data.errors[first][0]) msg = result.data.errors[first][0];
                }
                showMessage(msg, true);
            }
        })
        .catch(function() { showMessage('<?php echo e(__("reviews::reviews.error_submit")); ?>', true); })
        .finally(function() { submitBtn.disabled = false; });
    });
})();
</script>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/product-reviews/_form.blade.php ENDPATH**/ ?>