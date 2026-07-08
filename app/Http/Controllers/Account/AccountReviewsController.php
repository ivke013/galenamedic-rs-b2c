<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Reviews\App\Models\ProductReview;

class AccountReviewsController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
    }

    /**
     * List authenticated user's product reviews (all statuses) with product info.
     */
    public function index(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        $storeId = $store?->id;

        $query = ProductReview::query()
            ->where('user_id', $request->user()->id)
            ->with(['product' => fn ($q) => $q->with('media')]);

        if ($storeId !== null) {
            $query->forStore($storeId);
        }

        $reviews = $query->orderByDesc('created_at')->paginate(10)->withQueryString();

        return view()->first([
            'theme::account.reviews.index',
            'account.reviews.index',
        ], [
            'reviews' => $reviews,
        ]);
    }
}
