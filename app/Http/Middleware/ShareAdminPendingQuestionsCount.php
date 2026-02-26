<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Modules\Catalog\App\Models\ProductQuestion;
use Modules\Catalog\App\Services\ProductQuestionService;
use Modules\Reviews\App\Models\ProductReview;
use Symfony\Component\HttpFoundation\Response;

class ShareAdminPendingQuestionsCount
{
    public const PENDING_REVIEWS_CACHE_KEY = 'admin.pending_reviews_count';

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
        }

        return $next($request);
    }
}
