<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\StoreResource;
use Illuminate\Http\JsonResponse;

class StoreController extends Controller
{
    /**
     * Get current store info (config, currency, locale).
     */
    public function show(): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        return (new StoreResource($store))->response();
    }
}
