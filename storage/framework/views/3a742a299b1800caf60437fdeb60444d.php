<?php
    $reviews = $reviews ?? $productReviews ?? collect();
    $productId = $productId ?? $product->id ?? 0;
    $storeId = $storeId ?? (function_exists('currentStore') ? currentStore()?->id : 0);
    $sort = $sort ?? 'newest';
?>
<div class="comment-list-wrapper p-6" id="product-reviews-section">
    <div class="comment-list-title flex items-center justify-between pb-6 border-b border-gray-300 mb-6">
        <div class="text-base font-semibold text-light-primary-text"><?php echo e(__('reviews::reviews.customer_ratings_review')); ?></div>
        <?php if($reviews->isNotEmpty()): ?>
        <div class="relative min-w-[100px]">
            <select id="review-sort-select" class="rounded-[100px]! filter-select label">
                <option value="newest" <?php echo e($sort === 'newest' ? 'selected' : ''); ?>><?php echo e(__('reviews::reviews.sort_newest')); ?></option>
                <option value="oldest"><?php echo e(__('reviews::reviews.sort_oldest')); ?></option>
                <option value="highest"><?php echo e(__('reviews::reviews.sort_highest')); ?></option>
                <option value="lowest"><?php echo e(__('reviews::reviews.sort_lowest')); ?></option>
                <option value="helpful"><?php echo e(__('reviews::reviews.sort_most_helpful')); ?></option>
            </select>
            <label for="review-sort-select" class="nice-select-label"><?php echo e(__('reviews::reviews.sort_by')); ?></label>
        </div>
        <?php endif; ?>
    </div>
    <ol class="comment-list" id="product-reviews-list" data-msg-thanks="<?php echo e(e(__('reviews::reviews.vote_thanks'))); ?>" data-msg-error="<?php echo e(e(__('reviews::reviews.error_submit'))); ?>" data-msg-session="<?php echo e(e(__('reviews::reviews.session_expired_vote'))); ?>" data-label-verified="<?php echo e(e(__('reviews::reviews.verified_purchase'))); ?>" data-label-helpful="<?php echo e(e(__('reviews::reviews.helpful'))); ?>" data-label-not-helpful="<?php echo e(e(__('reviews::reviews.not_helpful'))); ?>" data-label-helpful-question="<?php echo e(e(__('reviews::reviews.helpful_question_desc'))); ?>" data-no-reviews="<?php echo e(e(__('reviews::reviews.no_reviews_yet'))); ?>">
        <?php $__empty_1 = true; $__currentLoopData = $reviews; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $review): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
        <?php
            $helpfulNum = (int) ($review->helpful_count ?? 0);
            $notHelpfulNum = (int) ($review->not_helpful_count ?? 0);
            $revRatingPct = min(100, round(($review->rating ?? 0) / 5 * 100));
        ?>
            <li class="comment">
                <div class="comment-body">
                    <div class="comment-avatar-card flex items-center gap-x-4 mb-3">
                        <div class="comment-author-avatar size-12 rounded-full overflow-hidden flex-shrink-0">
                            <img src="<?php echo e($review->customer?->avatar_url ?? current_theme_asset_url('assets/images/blog/user-avatar-1.png')); ?>" alt="" class="rounded-full w-full h-full object-cover">
                        </div>
                        <div class="comment-author-info flex-1">
                            <p class="comment-author font-semibold text-light-primary-text"><?php echo e($review->display_name ?? __('reviews::reviews.guest')); ?></p>
                        </div>
                    </div>
                    <div class="flex items-center mb-3">
                        <div class="rating-section flex items-center relative after:absolute after:h-[22px] after:w-px after:right-0 after:top-1/2 after:-translate-y-1/2 after:bg-gray-300 pr-3">
                            <div class="bg-[url('../images/star-icon.png')] w-[90px] h-4.5 bg-repeat-x overflow-hidden bg-position-[0_0]">
                                <div style="width: <?php echo e($revRatingPct); ?>%" class="bg-[url('../images/star-icon.png')] h-4.5 bg-repeat-x bg-position-[0_-18px]"></div>
                            </div>
                            <span class="text-sm leading-[22px] font-normal inline-flex ml-2 text-light-primary-text"><?php echo e(number_format($review->rating ?? 0, 1)); ?></span>
                        </div>
                        <?php if($review->is_verified_purchase): ?>
                        <div class="flex items-center gap-x-1 pl-3">
                            <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M11.5269 3.13379L13.9331 3.67969L13.7065 6.13965L15.3335 8L13.7065 9.86035L13.9331 12.3203L11.5269 12.8662L10.2661 14.9932L7.99951 14.0195L5.73291 15L4.47314 12.873L2.06689 12.3271L2.29346 9.86035L0.666504 8L2.29346 6.13379L2.06689 3.66699L4.47314 3.12695L5.73291 1L7.99951 1.97363L10.2661 1L11.5269 3.13379ZM6.72607 9.17285L5.18018 7.62012L4.19287 8.60645L6.72607 11.1465L11.6128 6.24707L10.6265 5.25977L6.72607 9.17285Z" fill="#088178"/>
                            </svg>
                            <p class="text-primary text-sm leading-[22px]"><?php echo e(__('reviews::reviews.verified_purchase')); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php if($review->title): ?>
                    <div class="font-semibold text-light-primary-text mb-2"><?php echo e($review->title); ?></div>
                    <?php endif; ?>
                    <div class="comment-content pl-0! pr-0! mb-3">
                        <p class="text-light-primary-text"><?php echo e($review->body); ?></p>
                    </div>
                    <div class="comment-actions flex md:items-center md:flex-row flex-col gap-y-3 md:gap-y-0">
                        <p class="text-sm leading-[22px] md:pr-3"><?php echo e(__('reviews::reviews.helpful_question_desc')); ?></p>
                        <form action="<?php echo e(route('storefront.reviews.vote', $review)); ?>" method="POST" class="review-vote-form inline" data-review-id="<?php echo e($review->id); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="vote" value="helpful">
                            <button type="submit" class="comment-action-item text-sm leading-[22px] inline-flex items-center gap-x-1 md:pr-3 relative md:after:absolute md:after:h-5 md:after:w-px md:after:right-0 md:after:top-1/2 md:after:-translate-y-1/2 md:after:bg-gray-300">
                                <i class="hgi hgi-stroke hgi-thumbs-up text-lg leading-[18px] text-light-primary-text"></i>
                                <?php echo e(__('reviews::reviews.helpful')); ?> (<span class="review-helpful-count"><?php echo e($helpfulNum); ?></span>)
                            </button>
                        </form>
                        <form action="<?php echo e(route('storefront.reviews.vote', $review)); ?>" method="POST" class="review-vote-form inline" data-review-id="<?php echo e($review->id); ?>">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="vote" value="not_helpful">
                            <button type="submit" class="comment-action-item text-sm leading-[22px] inline-flex items-center gap-x-1 md:pl-3">
                                <i class="hgi hgi-stroke hgi-thumbs-down text-lg leading-[18px] text-light-primary-text"></i>
                                <?php echo e(__('reviews::reviews.not_helpful')); ?> (<span class="review-not-helpful-count"><?php echo e($notHelpfulNum); ?></span>)
                            </button>
                        </form>
                    </div>
                </div>
            </li>
        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
        <li><p class="text-light-secondary-text"><?php echo e(__('reviews::reviews.no_reviews_yet')); ?></p></li>
        <?php endif; ?>
    </ol>
    <?php if($reviews instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $reviews->hasPages()): ?>
        <?php echo e($reviews->withQueryString()->links('theme::pagination.comment')); ?>

    <?php endif; ?>
</div>
<?php /**PATH D:\Radni\B2C-main\themes/storefront/storefront-galena-medic/views/product-reviews/_list.blade.php ENDPATH**/ ?>