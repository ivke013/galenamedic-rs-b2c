<?php

namespace Modules\Reviews\App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Product;
use Modules\Reviews\App\Http\Requests\StoreReviewRequest;
use Modules\Reviews\App\Models\ProductReview;
use Modules\Reviews\App\Models\ProductReviewVote;
use Modules\Reviews\App\Repositories\ProductReviewRepository;
use Modules\Reviews\App\Services\ReviewService;
use Modules\Store\App\Models\Store;

class StorefrontReviewController extends Controller
{
    public function __construct(
        protected ProductReviewRepository $repository,
        protected ReviewService $reviewService
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            if ($request->wantsJson()) {
                return response()->json(['data' => [], 'has_more' => false], 200);
            }
            abort(404);
        }

        $productId = (int) $request->input('product_id');
        $storeId = (int) $request->input('store_id', $store->id);
        if ($storeId !== $store->id) {
            $storeId = $store->id;
        }
        if ($productId < 1) {
            if ($request->wantsJson()) {
                return response()->json(['data' => [], 'has_more' => false], 200);
            }
            abort(404);
        }

        $page = (int) $request->input('page', 1);
        $perPage = min(20, (int) $request->input('per_page', 10));
        $sort = $request->input('sort', 'newest');
        if (!in_array($sort, ['newest', 'highest', 'lowest', 'most_helpful'], true)) {
            $sort = 'newest';
        }

        $paginator = $this->repository->getApprovedForProduct($storeId, $productId, $perPage, $page, $sort);

        if ($request->wantsJson()) {
            $items = $paginator->getCollection()->map(function (ProductReview $r) {
                return [
                    'id' => $r->id,
                    'rating' => $r->rating,
                    'title' => $r->title,
                    'body' => $r->body,
                    'display_name' => $r->display_name,
                    'is_verified_purchase' => $r->is_verified_purchase,
                    'created_at' => $r->created_at?->toIso8601String(),
                    'helpful_count' => (int) ($r->helpful_count ?? 0),
                    'not_helpful_count' => (int) ($r->not_helpful_count ?? 0),
                ];
            });
            return response()->json([
                'data' => $items,
                'has_more' => $paginator->hasMorePages(),
                'total' => $paginator->total(),
            ]);
        }

        return view('reviews::front.reviews._list', [
            'reviews' => $paginator,
            'productId' => $productId,
            'storeId' => $storeId,
            'sort' => $sort,
        ]);
    }

    public function store(StoreReviewRequest $request): JsonResponse|RedirectResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Not found'], 404);
            }
            abort(404);
        }

        $productId = (int) $request->input('product_id');
        $product = Product::query()
            ->where('id', $productId)
            ->where('enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->firstOrFail();

        $data = $request->validated();
        $data['ip_address'] = $request->ip();
        $data['user_agent'] = $request->userAgent();

        try {
            $this->reviewService->createReview($store, $product, $request->user(), $data);
        } catch (\InvalidArgumentException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage(), 'errors' => ['rating' => [$e->getMessage()]]], 422);
            }
            return redirect()->back()->withErrors(['rating' => $e->getMessage()])->withInput();
        }

        if ($request->wantsJson()) {
            return response()->json(['message' => __('reviews::reviews.submit_success')]);
        }
        return redirect()->back()->with('review_submit_success', __('reviews::reviews.submit_success'));
    }

    public function vote(Request $request, ProductReview $review): JsonResponse|RedirectResponse
    {
        $request->validate(['vote' => 'required|in:helpful,not_helpful']);

        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store || $review->store_id !== (int) $store->id) {
            if ($request->wantsJson()) {
                return response()->json(['message' => __('reviews::reviews.error_submit')], 404);
            }
            abort(404);
        }
        if ($review->status !== ProductReview::STATUS_APPROVED) {
            if ($request->wantsJson()) {
                return response()->json(['message' => __('reviews::reviews.error_submit')], 404);
            }
            abort(404);
        }

        $userId = auth()->id();
        $ip = $request->ip();

        $existing = ProductReviewVote::query()
            ->where('review_id', $review->id)
            ->where(function ($q) use ($userId, $ip) {
                if ($userId) {
                    $q->where('user_id', $userId);
                } else {
                    $q->whereNull('user_id')->where('ip_address', $ip);
                }
            })
            ->first();

        if ($existing) {
            $msg = __('reviews::reviews.already_voted', [], 'You have already voted.');
            if ($request->wantsJson()) {
                return response()->json(['message' => $msg], 422);
            }
            return redirect()->back()->with('review_vote_message', $msg);
        }

        ProductReviewVote::create([
            'review_id' => $review->id,
            'user_id' => $userId,
            'ip_address' => $userId ? null : $ip,
            'vote' => $request->input('vote'),
        ]);

        $msg = __('reviews::reviews.vote_thanks', [], 'Thank you for your vote.');
        if ($request->wantsJson()) {
            $helpfulCount = $review->votes()->where('vote', ProductReviewVote::VOTE_HELPFUL)->count();
            $notHelpfulCount = $review->votes()->where('vote', ProductReviewVote::VOTE_NOT_HELPFUL)->count();
            return response()->json([
                'message' => $msg,
                'helpful_count' => $helpfulCount,
                'not_helpful_count' => $notHelpfulCount,
            ]);
        }
        return redirect()->back()->with('review_vote_success', $msg);
    }
}
