<?php

namespace Modules\Reviews\App\Observers;

use Modules\Reviews\App\Models\ProductReview;
use Modules\Reviews\App\Services\ReviewService;

class ProductReviewObserver
{
    public function __construct(
        protected ReviewService $reviewService
    ) {}

    public function updated(ProductReview $review): void
    {
        if ($review->isDirty('status')) {
            $this->reviewService->recalcAggregate($review->store_id, $review->product_id);
        }
    }

    public function deleted(ProductReview $review): void
    {
        if ($review->isForceDeleting()) {
            return;
        }
        $this->reviewService->recalcAggregate($review->store_id, $review->product_id);
    }

    public function restored(ProductReview $review): void
    {
        $this->reviewService->recalcAggregate($review->store_id, $review->product_id);
    }
}
