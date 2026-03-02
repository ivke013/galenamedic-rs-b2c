<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Modules\Catalog\App\Models\ProductQuestion;
use Modules\Catalog\App\Services\ProductQuestionService;
use Modules\Inventory\App\Models\InventoryReplenishmentOrder;
use Modules\Orders\App\Models\Order;
use Modules\Reviews\App\Models\ProductReview;
use Symfony\Component\HttpFoundation\Response;

class ShareAdminPendingQuestionsCount
{
    public const PENDING_REVIEWS_CACHE_KEY = 'admin.pending_reviews_count';
    public const NEW_ORDERS_CACHE_KEY = 'admin.new_orders_count';
    public const PENDING_REPLENISHMENTS_CACHE_KEY = 'admin.pending_replenishments_count';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin*') || $request->is('dashboard*')) {
            $questionsCount = Cache::remember(
                ProductQuestionService::ADMIN_PENDING_COUNT_CACHE_KEY,
                60,
                fn () => ProductQuestion::where('status', ProductQuestion::STATUS_PENDING)->count()
            );
            View::share('pending_questions_count', (int) $questionsCount);

            $reviewsCount = Cache::remember(
                self::PENDING_REVIEWS_CACHE_KEY,
                60,
                fn () => ProductReview::where('status', ProductReview::STATUS_PENDING)->count()
            );
            View::share('pending_reviews_count', (int) $reviewsCount);

            $newOrdersCount = Cache::remember(
                self::NEW_ORDERS_CACHE_KEY,
                60,
                fn () => Order::where('status', Order::STATUS_PENDING)->count()
            );
            View::share('new_orders_count', (int) $newOrdersCount);

            $pendingReplenishmentsCount = Cache::remember(
                self::PENDING_REPLENISHMENTS_CACHE_KEY,
                60,
                fn () => InventoryReplenishmentOrder::whereIn('status', [
                    InventoryReplenishmentOrder::STATUS_DRAFT,
                    InventoryReplenishmentOrder::STATUS_ORDERED,
                    InventoryReplenishmentOrder::STATUS_PARTIALLY_RECEIVED,
                ])->count()
            );
            View::share('pending_replenishments_count', (int) $pendingReplenishmentsCount);
        }

        return $next($request);
    }
}
