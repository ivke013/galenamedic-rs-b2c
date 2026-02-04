<?php

namespace Modules\Reviews\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Reviews\App\Models\Review;
use Modules\Reviews\App\Services\ReviewService;
use Modules\Catalog\App\Models\Product;

/**
 * ReviewController - Review management
 * 
 * @package Modules\Reviews\App\Http\Controllers
 */
class ReviewController extends Controller
{
    /**
     * ReviewService instance
     * 
     * @var ReviewService
     */
    protected ReviewService $reviewService;

    /**
     * ReviewController constructor
     * 
     * @param ReviewService $reviewService
     */
    public function __construct(ReviewService $reviewService)
    {
        $this->reviewService = $reviewService;
    }

    /**
     * Display a listing of reviews
     * 
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        $query = Review::with('product');

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by product
        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        $reviews = $query->paginate(20);

        return view('reviews::index', compact('reviews'));
    }

    /**
     * Store a newly created review
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'title' => 'nullable|string|max:255',
            'comment' => 'nullable|string',
            'is_verified_purchase' => 'nullable|boolean',
        ]);

        $review = $this->reviewService->create($request->all());

        return redirect()->back()->with('success', 'Review submitted successfully. It will be reviewed before publication.');
    }

    /**
     * Approve review
     * 
     * @param Review $review Review instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function approve(Review $review)
    {
        $this->reviewService->approve($review);

        return redirect()->back()->with('success', 'Review approved');
    }

    /**
     * Reject review
     * 
     * @param Review $review Review instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function reject(Review $review)
    {
        $this->reviewService->reject($review);

        return redirect()->back()->with('success', 'Review rejected');
    }

    /**
     * Get reviews for product (API)
     * 
     * @param Product $product Product instance
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProductReviews(Product $product)
    {
        $reviews = Review::where('product_id', $product->id)
            ->where('status', Review::STATUS_APPROVED)
            ->with('product')
            ->latest()
            ->paginate(10);

        $averageRating = $this->reviewService->getAverageRating($product);
        $reviewCount = $this->reviewService->getReviewCount($product);

        return response()->json([
            'reviews' => $reviews,
            'average_rating' => $averageRating,
            'review_count' => $reviewCount,
        ]);
    }
}
