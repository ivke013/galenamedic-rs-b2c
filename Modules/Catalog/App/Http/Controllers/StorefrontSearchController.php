<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\UserSearchHistory;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Product;

class StorefrontSearchController extends Controller
{
    /** Limit for header suggest results. */
    private const SUGGEST_LIMIT = 8;

    /** Limit for recent searches in dropdown. */
    private const RECENT_SEARCHES_LIMIT = 10;

    /**
     * AJAX suggest: HTML fragment for header search dropdown.
     * GET /pretraga/suggest?q=...
     */
    public function suggest(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        $recent_searches = [];
        if ($store && auth()->check()) {
            $recent_searches = UserSearchHistory::recentForUser((int) auth()->id(), self::RECENT_SEARCHES_LIMIT);
        }
        $viewData = ['products' => collect(), 'total' => 0, 'query' => '', 'recent_searches' => $recent_searches, 'store' => $store];

        if (! $store) {
            return \Illuminate\Support\Facades\View::first(
                ['theme::partials.header-search-results', 'catalog::partials.header-search-results'],
                $viewData
            );
        }

        $q = trim((string) $request->query('q', ''));
        if ($q === '') {
            return \Illuminate\Support\Facades\View::first(
                ['theme::partials.header-search-results', 'catalog::partials.header-search-results'],
                $viewData
            );
        }

        // Do not record in suggest – only record when user submits (index page) so we don't store v, v7, v72, v725 separately.

        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
        $baseQuery = Product::query()
            ->where('products.enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->whereNull('products.parent_id')
            ->where(function ($qb) use ($like) {
                $qb->where('products.name', 'like', $like)
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhere('products.short_description', 'like', $like);
            });

        $total = (clone $baseQuery)->count();
        $products = (clone $baseQuery)
            ->with(['media'])
            ->orderByRaw('(products.created_at IS NULL) DESC')
            ->orderByDesc('products.created_at')
            ->orderByDesc('products.id')
            ->limit(self::SUGGEST_LIMIT)
            ->get();

        $recent_searches = auth()->check()
            ? UserSearchHistory::recentForUser((int) auth()->id(), self::RECENT_SEARCHES_LIMIT)
            : [];

        return \Illuminate\Support\Facades\View::first([
            'theme::partials.header-search-results',
            'catalog::partials.header-search-results',
        ], [
            'products' => $products,
            'total' => $total,
            'query' => $q,
            'store' => $store,
            'recent_searches' => $recent_searches,
        ]);
    }

    /**
     * Record a search query for the current user (e.g. when clicking a suggested product).
     * POST /pretraga/record – expects JSON { "q": "..." } or form q=...
     */
    public function record(Request $request)
    {
        if (! auth()->check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        $store = function_exists('currentStore') ? currentStore() : null;
        $q = trim((string) ($request->input('q') ?? $request->query('q') ?? ''));
        if ($q !== '' && mb_strlen($q) <= 200) {
            UserSearchHistory::record((int) auth()->id(), $q, $store?->id);
        }

        return response()->noContent();
    }

    /**
     * Show search page with product results.
     * GET /pretraga?q=... or /search?q=...
     */
    public function index(Request $request): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            abort(404);
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '' && auth()->check()) {
            UserSearchHistory::record((int) auth()->id(), $q, $store->id ?? null);
        }
        $perPage = (int) $request->query('per_page', 12);
        $perPage = $perPage > 0 && $perPage <= 48 ? $perPage : 12;
        $sortBy = $request->query('sort', 'newest');
        $sortDir = $request->query('dir', 'desc');

        $products = collect();
        if ($q !== '') {
            $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $q).'%';
            $query = Product::query()
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                ->where(function ($qb) use ($like) {
                    $qb->where('products.name', 'like', $like)
                        ->orWhere('products.sku', 'like', $like)
                        ->orWhere('products.short_description', 'like', $like);
                });

            // Exclude variant children so we show parent configurable (optional: show all; here we show only "main" products)
            $query->whereNull('products.parent_id');

            switch ($sortBy) {
                case 'name':
                    $query->orderBy('products.name', $sortDir === 'desc' ? 'desc' : 'asc');
                    break;
                case 'price':
                    $query->orderBy('products.price', $sortDir === 'desc' ? 'desc' : 'asc');
                    break;
                case 'newest':
                default:
                    $query->orderByRaw('(products.created_at IS NULL) DESC')
                        ->orderByDesc('products.created_at')
                        ->orderByDesc('products.id');
                    break;
            }

            $products = $query->with(['media', 'brand'])->paginate($perPage)->withQueryString();
        }

        return view('search', [
            'pageType' => 'search',
            'query' => $q,
            'products' => $products,
        ]);
    }
}
