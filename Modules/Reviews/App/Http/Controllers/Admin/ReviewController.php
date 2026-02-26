<?php

namespace Modules\Reviews\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Reviews\App\Http\Requests\ModerationRequest;
use Modules\Reviews\App\Models\ProductReview;
use Modules\Reviews\App\Repositories\ProductReviewRepository;
use Modules\Reviews\App\Services\ReviewService;
use Modules\Store\App\Models\Store;

class ReviewController extends Controller
{
    public function __construct(
        protected ProductReviewRepository $repository,
        protected ReviewService $reviewService
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'store_id' => $request->input('store_id'),
            'product_id' => $request->input('product_id'),
            'status' => $request->input('status', 'all'),
            'rating' => $request->input('rating'),
            'is_verified_purchase' => $request->input('is_verified_purchase'),
            'date_from' => $request->input('date_from'),
            'date_to' => $request->input('date_to'),
            'per_page' => (int) $request->input('per_page', 15),
        ];
        $reviews = $this->repository->getForAdmin($filters);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('reviews::admin.reviews.index', [
            'reviews' => $reviews,
            'filters' => $filters,
            'stores' => $stores,
        ]);
    }

    public function show(ProductReview $review): View
    {
        $review->load(['product', 'store', 'user']);

        return view('reviews::admin.reviews.show', ['review' => $review]);
    }

    public function approve(ProductReview $review): RedirectResponse
    {
        $this->reviewService->approveReview($review, auth()->id());

        return redirect()
            ->back()
            ->with('success', __('reviews::reviews.approved_success', [], 'Review approved.'));
    }

    public function reject(ModerationRequest $request, ProductReview $review): RedirectResponse
    {
        $this->reviewService->rejectReview($review, auth()->id(), $request->validated('reject_reason'));

        return redirect()
            ->back()
            ->with('success', __('reviews::reviews.rejected_success', [], 'Review rejected.'));
    }

    public function bulkApprove(Request $request): RedirectResponse
    {
        $request->validate(['review_ids' => 'required|array', 'review_ids.*' => 'integer|exists:product_reviews,id']);

        $ids = $request->input('review_ids', []);
        $reviews = ProductReview::query()->whereIn('id', $ids)->get();
        foreach ($reviews as $r) {
            $this->reviewService->approveReview($r, auth()->id());
        }

        return redirect()
            ->back()
            ->with('success', trans_choice('reviews::reviews.bulk_approved', count($ids), ['count' => count($ids)]));
    }

    public function bulkReject(Request $request): RedirectResponse
    {
        $request->validate([
            'review_ids' => 'required|array',
            'review_ids.*' => 'integer|exists:product_reviews,id',
            'reject_reason' => 'nullable|string|max:1000',
        ]);

        $ids = $request->input('review_ids', []);
        $reason = $request->input('reject_reason');
        $reviews = ProductReview::query()->whereIn('id', $ids)->get();
        foreach ($reviews as $r) {
            $this->reviewService->rejectReview($r, auth()->id(), $reason);
        }

        return redirect()
            ->back()
            ->with('success', trans_choice('reviews::reviews.bulk_rejected', count($ids), ['count' => count($ids)]));
    }
}
