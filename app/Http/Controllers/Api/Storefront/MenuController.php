<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\MenuItemResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Cms\App\Services\MenuService;

class MenuController extends Controller
{
    public function __construct(
        protected MenuService $menuService
    ) {}

    /**
     * Get menu by location (e.g. header, footer).
     */
    public function show(Request $request, string $location): JsonResponse
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            return response()->json(['message' => 'Store not found'], 404);
        }

        $menu = $this->menuService->getMenuByLocation($location, $store->id);
        if (! $menu) {
            return response()->json(['items' => []]);
        }

        return response()->json([
            'id' => $menu->id,
            'location' => $menu->location,
            'name' => $menu->name,
            'items' => MenuItemResource::collection($menu->items),
        ]);
    }
}
