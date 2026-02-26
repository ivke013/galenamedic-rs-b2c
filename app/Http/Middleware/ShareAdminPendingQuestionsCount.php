<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ShareAdminPendingQuestionsCount
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin*') || $request->is('dashboard*')) {
            $count = Cache::remember(
                \Modules\Catalog\App\Services\ProductQuestionService::ADMIN_PENDING_COUNT_CACHE_KEY,
                60,
                function () {
                    return \Modules\Catalog\App\Models\ProductQuestion::where(
                        'status',
                        \Modules\Catalog\App\Models\ProductQuestion::STATUS_PENDING
                    )->count();
                }
            );
            View::share('pending_questions_count', (int) $count);
        }

        return $next($request);
    }
}
