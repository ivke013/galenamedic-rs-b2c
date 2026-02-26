<?php

namespace Modules\Reviews\App\Services;

use Illuminate\Support\Facades\Cache;
use Modules\Catalog\App\Models\Product;
use Modules\Reviews\App\Models\ProductReview;
use Modules\Reviews\App\Models\ProductReviewAggregate;
use Modules\Reviews\App\Repositories\ProductReviewRepository;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;

class ReviewService
{
    public function __construct(
        protected ProductReviewRepository $repository
    ) {}

    public function createReview(Store $store, Product $product, ?User $user, array $data): ProductReview
    {
        if ($user && $this->repository->hasExistingReviewForUser($store->id, $product->id, $user->id)) {
            throw new \InvalidArgumentException(__('reviews::reviews.one_review_per_product', [], 'You have already submitted a review for this product.'));
        }
        $guestEmail = $data['guest_email'] ?? null;
        if (!$user && $guestEmail && $this->repository->hasExistingReviewForGuest($store->id, $product->id, $guestEmail)) {
            throw new \InvalidArgumentException(__('reviews::reviews.one_review_per_product', [], 'You have already submitted a review for this product.'));
        }

        $payload = [
            'store_id' => $store->id,
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'guest_name' => $data['guest_name'] ?? null,
            'guest_email' => $data['guest_email'] ?? null,
            'rating' => (int) $data['rating'],
            'title' => $data['title'] ?? null,
            'body' => $data['body'] ?? null,
            'status' => ProductReview::STATUS_PENDING,
            'is_verified_purchase' => (bool) ($data['is_verified_purchase'] ?? false),
            'ip_address' => $data['ip_address'] ?? null,
            'user_agent' => $data['user_agent'] ?? null,
        ];

        $review = $this->repository->create($payload);
        Cache::forget(\App\Http\Middleware\ShareAdminPendingQuestionsCount::PENDING_REVIEWS_CACHE_KEY);
        return $review;
    }

    public function approveReview(ProductReview $review, $adminId): ProductReview
    {
        $review->update([
            'status' => ProductReview::STATUS_APPROVED,
            'approved_at' => now(),
            'approved_by' => $adminId,
            'rejected_at' => null,
            'rejected_by' => null,
            'reject_reason' => null,
        ]);

        $this->logReviewAction($review, 'approved', null);
        $this->recalcAggregate($review->store_id, $review->product_id);
        Cache::forget(\App\Http\Middleware\ShareAdminPendingQuestionsCount::PENDING_REVIEWS_CACHE_KEY);

        return $review->fresh();
    }

    public function rejectReview(ProductReview $review, $adminId, ?string $reason = null): ProductReview
    {
        $review->update([
            'status' => ProductReview::STATUS_REJECTED,
            'rejected_at' => now(),
            'rejected_by' => $adminId,
            'reject_reason' => $reason,
            'approved_at' => null,
            'approved_by' => null,
        ]);

        $this->logReviewAction($review, 'rejected', $reason);
        Cache::forget(\App\Http\Middleware\ShareAdminPendingQuestionsCount::PENDING_REVIEWS_CACHE_KEY);

        return $review->fresh();
    }

    public function recalcAggregate(int $storeId, int $productId): ProductReviewAggregate
    {
        $stats = ProductReview::query()
            ->forStore($storeId)
            ->forProduct($productId)
            ->approved()
            ->selectRaw('COUNT(*) as reviews_count, AVG(rating) as avg_rating')
            ->selectRaw('SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as rating_1_count')
            ->selectRaw('SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as rating_2_count')
            ->selectRaw('SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as rating_3_count')
            ->selectRaw('SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as rating_4_count')
            ->selectRaw('SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as rating_5_count')
            ->first();

        $reviewsCount = (int) ($stats->reviews_count ?? 0);
        $avgRating = $reviewsCount > 0 ? round((float) $stats->avg_rating, 2) : 0;

        return ProductReviewAggregate::updateOrCreate(
            [
                'store_id' => $storeId,
                'product_id' => $productId,
            ],
            [
                'reviews_count' => $reviewsCount,
                'avg_rating' => $avgRating,
                'rating_1_count' => (int) ($stats->rating_1_count ?? 0),
                'rating_2_count' => (int) ($stats->rating_2_count ?? 0),
                'rating_3_count' => (int) ($stats->rating_3_count ?? 0),
                'rating_4_count' => (int) ($stats->rating_4_count ?? 0),
                'rating_5_count' => (int) ($stats->rating_5_count ?? 0),
                'last_calculated_at' => now(),
            ]
        );
    }

    protected function logReviewAction(ProductReview $review, string $action, ?string $note): void
    {
        if (!function_exists('activity')) {
            return;
        }
        activity()
            ->causedBy(auth()->user())
            ->performedOn($review)
            ->withProperties(['action' => $action, 'note' => $note])
            ->log("review_{$action}");
    }
}
