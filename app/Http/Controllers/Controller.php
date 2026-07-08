<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller as BaseController;

class Controller extends BaseController
{
    use AuthorizesRequests, ValidatesRequests;

    /**
     * Ensure app locale is set from storefront language preference.
     * Cookie/session take precedence (user's explicit choice from language switcher);
     * then header/input for AJAX when cookie not sent.
     */
    protected function ensureStorefrontLocale(Request $request): void
    {
        $locale = $request->cookie('storefront_locale')
            ?? session('storefront_locale')
            ?? $request->header('X-Storefront-Locale')
            ?? $request->input('storefront_locale');
        $available = config('app.available_locales', ['en', 'sr']);
        if ($locale && in_array($locale, $available, true)) {
            app()->setLocale($locale);
        }
    }
}
