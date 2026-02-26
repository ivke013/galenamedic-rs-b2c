<?php

namespace Modules\Catalog\App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Modules\Catalog\App\Models\ProductQuestion;

class ProductQuestionRepository
{
    public function getVisibleForProduct(int $productId, int $storeId, int $limit = 10, int $offset = 0): Collection
    {
        return ProductQuestion::query()
            ->forStore($storeId)
            ->where('product_id', $productId)
            ->visible()
            ->orderByDesc('is_featured')
            ->orderByDesc('answered_at')
            ->orderByDesc('created_at')
            ->offset($offset)
            ->limit($limit)
            ->get();
    }

    /**
     * For JSON-LD FAQPage: max 5–8 items, featured first, then by date. Text only (strip HTML).
     */
    public function getForSchema(int $productId, int $storeId, int $max = 8): array
    {
        $questions = ProductQuestion::query()
            ->forStore($storeId)
            ->where('product_id', $productId)
            ->visible()
            ->orderByDesc('is_featured')
            ->orderByDesc('answered_at')
            ->limit($max)
            ->get();

        return $questions->map(function (ProductQuestion $q) {
            return [
                'question' => strip_tags($q->question_text),
                'answer' => strip_tags($q->answer_text ?? ''),
            ];
        })->filter(fn ($item) => $item['question'] !== '' && $item['answer'] !== '')->values()->all();
    }

    public function getForAdmin(array $filters): LengthAwarePaginator
    {
        $query = ProductQuestion::query()
            ->with(['product', 'store', 'user']);

        if (!empty($filters['product_id'])) {
            $query->where('product_id', (int) $filters['product_id']);
        }
        if (!empty($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        $query->orderByDesc('created_at');

        return $query->paginate((int) ($filters['per_page'] ?? 15))
            ->withQueryString();
    }

    public function create(array $data): ProductQuestion
    {
        return ProductQuestion::create($data);
    }

    public function update(ProductQuestion $question, array $data): ProductQuestion
    {
        $question->update($data);
        return $question->fresh();
    }

    public function countVisibleForProduct(int $productId, int $storeId): int
    {
        return ProductQuestion::query()
            ->forStore($storeId)
            ->where('product_id', $productId)
            ->visible()
            ->count();
    }
}
