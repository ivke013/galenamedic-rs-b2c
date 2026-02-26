<?php

namespace Modules\Catalog\App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Modules\Catalog\App\Models\ProductQuestion;
use Modules\Catalog\App\Repositories\ProductQuestionRepository;

class ProductQuestionService
{
    private const CACHE_KEY_PREFIX = 'catalog:product_questions:';
    private const CACHE_TTL_SECONDS = 600; // 10 min
    public const ADMIN_PENDING_COUNT_CACHE_KEY = 'admin.pending_questions_count';

    public function __construct(
        private ProductQuestionRepository $repository
    ) {}

    public function getVisibleForProduct(int $productId, int $storeId, int $limit = 10, int $offset = 0)
    {
        $cacheKey = $this->cacheKey($productId, $storeId);
        if ($offset === 0) {
            $cached = Cache::get($cacheKey);
            if ($cached !== null && isset($cached['limit']) && $cached['limit'] === $limit) {
                return collect($cached['items']);
            }
            $items = $this->repository->getVisibleForProduct($productId, $storeId, $limit, 0);
            Cache::put($cacheKey, ['limit' => $limit, 'items' => $items->all()], self::CACHE_TTL_SECONDS);
            return $items;
        }
        return $this->repository->getVisibleForProduct($productId, $storeId, $limit, $offset);
    }

    public function getForSchema(int $productId, int $storeId, int $max = 8): array
    {
        $cacheKey = $this->cacheKey($productId, $storeId) . ':schema';
        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($productId, $storeId, $max) {
            return $this->repository->getForSchema($productId, $storeId, $max);
        });
    }

    public function getForAdmin(array $filters)
    {
        return $this->repository->getForAdmin($filters);
    }

    public function create(array $data): ProductQuestion
    {
        $question = $this->repository->create($data);
        $this->invalidateCache($question->product_id, $question->store_id);
        Cache::forget(self::ADMIN_PENDING_COUNT_CACHE_KEY);
        Event::dispatch(new \Modules\Catalog\App\Events\ProductQuestionSubmitted($question));
        return $question;
    }

    public function answer(ProductQuestion $question, string $answerText, string $status): ProductQuestion
    {
        $this->repository->update($question, [
            'answer_text' => $answerText,
            'answered_by' => auth()->id(),
            'answered_at' => now(),
            'status' => $status,
        ]);
        $this->invalidateCache($question->product_id, $question->store_id);
        Cache::forget(self::ADMIN_PENDING_COUNT_CACHE_KEY);
        return $question->fresh();
    }

    public function hide(ProductQuestion $question): ProductQuestion
    {
        $this->repository->update($question, ['status' => ProductQuestion::STATUS_HIDDEN]);
        $this->invalidateCache($question->product_id, $question->store_id);
        Cache::forget(self::ADMIN_PENDING_COUNT_CACHE_KEY);
        return $question->fresh();
    }

    public function toggleFeatured(ProductQuestion $question): ProductQuestion
    {
        $this->repository->update($question, ['is_featured' => !$question->is_featured]);
        $this->invalidateCache($question->product_id, $question->store_id);
        return $question->fresh();
    }

    public function countVisibleForProduct(int $productId, int $storeId): int
    {
        return $this->repository->countVisibleForProduct($productId, $storeId);
    }

    private function cacheKey(int $productId, int $storeId): string
    {
        return self::CACHE_KEY_PREFIX . $productId . ':' . $storeId;
    }

    private function invalidateCache(int $productId, int $storeId): void
    {
        Cache::forget($this->cacheKey($productId, $storeId));
        Cache::forget($this->cacheKey($productId, $storeId) . ':schema');
    }
}
