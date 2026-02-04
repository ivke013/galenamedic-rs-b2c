<?php

namespace Modules\Reviews\App\Services;

use Modules\Reviews\App\Models\Review;
use Modules\Catalog\App\Models\Product;
use App\Events\Reviews\ReviewCreated;
use App\Events\Reviews\ReviewUpdated;
use App\Events\Reviews\ReviewApproved;
use App\Events\Reviews\ReviewRejected;

/**
 * ReviewService - Business logika za reviews
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Ratings sistem management
 * - Moderacija komentara
 * - Integracija sa Product modelom
 * - Emituje evente: ReviewCreated, ReviewUpdated, ReviewApproved, ReviewRejected
 * 
 * @package Modules\Reviews\App\Services
 */
class ReviewService
{
    /**
     * Create a new review
     * 
     * @param array $data Review data
     * @return Review
     */
    public function create(array $data): Review
    {
        $review = Review::create([
            'product_id' => $data['product_id'],
            'customer_id' => $data['customer_id'] ?? null,
            'rating' => $data['rating'],
            'title' => $data['title'] ?? null,
            'comment' => $data['comment'] ?? null,
            'status' => Review::STATUS_PENDING, // Default to pending for moderation
            'is_verified_purchase' => $data['is_verified_purchase'] ?? false,
        ]);

        event(new ReviewCreated($review));

        return $review;
    }

    /**
     * Update review
     * 
     * @param Review $review Review instance
     * @param array $data Review data
     * @return Review
     */
    public function update(Review $review, array $data): Review
    {
        $review->update($data);

        event(new ReviewUpdated($review));

        return $review;
    }

    /**
     * Approve review
     * 
     * @param Review $review Review instance
     * @return Review
     */
    public function approve(Review $review): Review
    {
        $review->update(['status' => Review::STATUS_APPROVED]);

        event(new ReviewApproved($review));

        return $review;
    }

    /**
     * Reject review
     * 
     * @param Review $review Review instance
     * @return Review
     */
    public function reject(Review $review): Review
    {
        $review->update(['status' => Review::STATUS_REJECTED]);

        event(new ReviewRejected($review));

        return $review;
    }

    /**
     * Get average rating for product
     * 
     * @param Product $product Product instance
     * @return float
     */
    public function getAverageRating(Product $product): float
    {
        return Review::where('product_id', $product->id)
            ->where('status', Review::STATUS_APPROVED)
            ->avg('rating') ?? 0.0;
    }

    /**
     * Get review count for product
     * 
     * @param Product $product Product instance
     * @return int
     */
    public function getReviewCount(Product $product): int
    {
        return Review::where('product_id', $product->id)
            ->where('status', Review::STATUS_APPROVED)
            ->count();
    }
}
