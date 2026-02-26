<?php

namespace Modules\Reviews\App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Modules\Reviews\App\Models\ProductReview;
use Modules\Reviews\App\Models\ProductReviewAggregate;
use Modules\Reviews\App\Models\ProductReviewVote;

class ProductReviewRepository
{
    public function getApprovedForProduct(int $storeId, int $productId, int $perPage = 10, int $page = 1, string $sort = 'newest'): LengthAwarePaginator
    {
        $query = ProductReview::query()
            ->forStore($storeId)
            ->forProduct($productId)
            ->approved()
            ->withCount([
                'votes as helpful_count' => fn ($q) => $q->where('vote', ProductReviewVote::VOTE_HELPFUL),
                'votes as not_helpful_count' => fn ($q) => $q->where('vote', ProductReviewVote::VOTE_NOT_HELPFUL),
            ]);

        switch ($sort) {
            case 'highest':
                $query->orderByDesc('rating')->orderByDesc('created_at');
                break;
            case 'lowest':
                $query->orderBy('rating')->orderByDesc('created_at');
                break;
            case 'most_helpful':
                $query->orderByRaw(
                    "((SELECT COUNT(*) FROM product_review_votes WHERE product_review_votes.review_id = product_reviews.id AND vote = 'helpful') - " .
                    "(SELECT COUNT(*) FROM product_review_votes WHERE product_review_votes.review_id = product_reviews.id AND vote = 'not_helpful')) DESC"
                );
                $query->orderByDesc('created_at');
                break;
            case 'newest':
            default:
                $query->orderByDesc('created_at');
                break;
        }

        return $query->paginate($perPage, ['*'], 'page', $page)->withQueryString();
    }

    public function getAggregate(int $storeId, int $productId): ?ProductReviewAggregate
    {
        return ProductReviewAggregate::query()
            ->where('store_id', $storeId)
            ->where('product_id', $productId)
            ->first();
    }

    /**
     * For JSON-LD: last N approved reviews, plain text only.
     */
    public function getForSchema(int $storeId, int $productId, int $max = 5): array
    {
        $reviews = ProductReview::query()
            ->forStore($storeId)
            ->forProduct($productId)
            ->approved()
            ->orderByDesc('created_at')
            ->limit($max)
            ->get();

        return $reviews->map(function (ProductReview $r) {
            return [
                'author' => $r->display_name ?: 'Anonymous',
                'datePublished' => $r->created_at?->toIso8601String(),
                'reviewBody' => strip_tags((string) $r->body),
                'name' => strip_tags((string) $r->title),
                'reviewRating' => (int) $r->rating,
            ];
        })->all();
    }

    public function getForAdmin(array $filters): LengthAwarePaginator
    {
        $query = ProductReview::query()
            ->with(['product', 'store', 'user'])
            ->withCount([
                'votes as helpful_count' => fn ($q) => $q->where('vote', ProductReviewVote::VOTE_HELPFUL),
                'votes as not_helpful_count' => fn ($q) => $q->where('vote', ProductReviewVote::VOTE_NOT_HELPFUL),
            ]);

        if (!empty($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }
        if (!empty($filters['product_id'])) {
            $query->where('product_id', (int) $filters['product_id']);
        }
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }
        if (isset($filters['rating']) && $filters['rating'] !== '' && $filters['rating'] !== null) {
            $query->where('rating', (int) $filters['rating']);
        }
        if (isset($filters['is_verified_purchase']) && $filters['is_verified_purchase'] !== '' && $filters['is_verified_purchase'] !== null) {
            $query->where('is_verified_purchase', (bool) $filters['is_verified_purchase']);
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $query->orderByDesc('created_at');

        return $query->paginate((int) ($filters['per_page'] ?? 15))->withQueryString();
    }

    public function create(array $data): ProductReview
    {
        return ProductReview::create($data);
    }

    public function hasExistingReviewForUser(int $storeId, int $productId, int $userId): bool
    {
        return ProductReview::query()
            ->forStore($storeId)
            ->forProduct($productId)
            ->where('user_id', $userId)
            ->whereIn('status', [ProductReview::STATUS_PENDING, ProductReview::STATUS_APPROVED])
            ->exists();
    }

    public function hasExistingReviewForGuest(int $storeId, int $productId, string $email): bool
    {
        return ProductReview::query()
            ->forStore($storeId)
            ->forProduct($productId)
            ->where('guest_email', $email)
            ->whereIn('status', [ProductReview::STATUS_PENDING, ProductReview::STATUS_APPROVED])
            ->exists();
    }
}
