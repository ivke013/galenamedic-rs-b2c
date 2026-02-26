<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Catalog\App\Http\Requests\StoreProductQuestionRequest;
use Modules\Catalog\App\Services\ProductQuestionService;

class ProductQuestionStorefrontController extends Controller
{
    public function __construct(
        protected ProductQuestionService $questionService
    ) {}

    /**
     * List visible questions for a product (JSON for lazy load).
     */
    public function index(Request $request): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            return response()->json(['error' => 'Store not found'], 400);
        }

        $productId = (int) $request->query('product_id');
        if (!$productId) {
            return response()->json(['error' => 'product_id required'], 400);
        }

        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(20, max(5, (int) $request->query('per_page', 10)));
        $offset = ($page - 1) * $perPage;

        $questions = $this->questionService->getVisibleForProduct($productId, $store->id, $perPage, $offset);
        $total = $this->questionService->countVisibleForProduct($productId, $store->id);

        $items = $questions->map(function ($q) {
            return [
                'id' => $q->id,
                'question_text' => $q->question_text,
                'answer_text' => $q->answer_text,
                'display_name' => $q->display_name,
                'created_at' => $q->created_at?->toIso8601String(),
                'answered_at' => $q->answered_at?->toIso8601String(),
                'is_featured' => $q->is_featured,
            ];
        });

        return response()->json([
            'data' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'has_more' => ($offset + $questions->count()) < $total,
        ]);
    }

    /**
     * Store a new question (guest or logged-in).
     */
    public function store(StoreProductQuestionRequest $request): RedirectResponse|JsonResponse
    {
        $data = $request->validated();
        unset($data['website_url']); // honeypot

        if ($request->user()) {
            $data['user_id'] = $request->user()->id;
            $data['guest_name'] = null;
            $data['guest_email'] = null;
        } else {
            $data['user_id'] = null;
        }

        $data['status'] = \Modules\Catalog\App\Models\ProductQuestion::STATUS_PENDING;

        $this->questionService->create($data);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => __('catalog::catalog.question_submitted'),
            ]);
        }

        return redirect()->back()->with('product_question_success', __('catalog::catalog.question_submitted'));
    }
}
