<?php

namespace Modules\Settings\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * CheckSettingsPermission - Permission middleware po tabu
 * 
 * @package Modules\Settings\App\Http\Middleware
 */
class CheckSettingsPermission
{
    /**
     * Handle an incoming request.
     * 
     * @param Request $request
     * @param Closure $next
     * @param string $tab Settings tab name
     * @return mixed
     */
    public function handle(Request $request, Closure $next, string $tab)
    {
        $permission = "settings.{$tab}.*";
        
        if (!auth()->user()->can($permission)) {
            abort(403, 'Unauthorized');
        }

        return $next($request);
    }
}
