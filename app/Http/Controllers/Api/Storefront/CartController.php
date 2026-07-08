<?php

namespace App\Http\Controllers\Api\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\Storefront\CartResource;
use App\Services\ApiCartService;
use App\Services\Core\MoneyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Product;

class CartController extends Controller
{
    public function __construct(
        protected ApiCartService $apiCartService,
        protected MoneyService $moneyService
    ) {}

    /**
     * Get cart contents.
     */
    public function index(Request $request): JsonResponse
    {
        $cart = $this->apiCartService->getCart($request);
        $cartItems = $this->apiCartService->enrichCartItems($cart);
        $subtotal = $this->apiCartService->getSubtotal($cart);
        $totalVat = $this->apiCartService->getTotalVat($cart);
        $total = $this->apiCartService->getTotal($cart);

        $response = response()->json(new CartResource([
            'items' => $cartItems,
            'subtotal' => $subtotal,
            'subtotal_formatted' => $this->moneyService->format($subtotal),
            'total_vat' => $totalVat,
            'total' => $total,
            'total_formatted' => $this->moneyService->format($total),
            'item_count' => $this->apiCartService->getItemCount($cart),
        ]));

        $token = $this->apiCartService->getOrCreateToken($request);
        if (! $request->header('X-Cart-Token')) {
            $response->header('X-Cart-Token', $token);
        }

        return $response;
    }

    /**
     * Add item to cart.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'product_id' => 'required|integer',
            'product_variant_id' => 'nullable|integer',
            'quantity' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'vat_rate' => 'nullable|integer|min:0|max:100',
            'bundle_selections' => 'nullable|string',
        ]);

        $priceInSmallestUnit = $this->moneyService->toSmallestUnit((float) $request->price);
        $product = Product::find((int) $request->product_id);
        $productType = $product ? ($request->product_variant_id ? 'simple' : ($product->type ?? 'simple')) : null;

        $bundleSelections = null;
        if ($request->filled('bundle_selections')) {
            $decoded = json_decode($request->bundle_selections, true);
            $bundleSelections = is_array($decoded) ? $decoded : null;
        }

        $cart = $this->apiCartService->addItem(
            $request,
            (int) $request->product_id,
            (int) $request->quantity,
            $priceInSmallestUnit,
            (int) ($request->vat_rate ?? 0),
            $request->product_variant_id ? (int) $request->product_variant_id : null,
            $productType,
            $bundleSelections
        );

        $cartItems = $this->apiCartService->enrichCartItems($cart);
        $subtotal = $this->apiCartService->getSubtotal($cart);
        $totalVat = $this->apiCartService->getTotalVat($cart);
        $total = $this->apiCartService->getTotal($cart);

        $response = response()->json(new CartResource([
            'items' => $cartItems,
            'subtotal' => $subtotal,
            'subtotal_formatted' => $this->moneyService->format($subtotal),
            'total_vat' => $totalVat,
            'total' => $total,
            'total_formatted' => $this->moneyService->format($total),
            'item_count' => $this->apiCartService->getItemCount($cart),
        ]), 201);

        $token = $this->apiCartService->getOrCreateToken($request);
        if (! $request->header('X-Cart-Token')) {
            $response->header('X-Cart-Token', $token);
        }

        return $response;
    }

    /**
     * Update item quantity.
     */
    public function update(Request $request, int $productId): JsonResponse
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
            'product_variant_id' => 'nullable|integer',
            'bundle_selections' => 'nullable|string',
        ]);

        $bundleSelections = null;
        if ($request->filled('bundle_selections')) {
            $decoded = json_decode($request->bundle_selections, true);
            $bundleSelections = is_array($decoded) ? $decoded : null;
        }

        $cart = $this->apiCartService->updateQuantity(
            $request,
            $productId,
            (int) $request->quantity,
            $request->product_variant_id ? (int) $request->product_variant_id : null,
            $bundleSelections
        );

        $cartItems = $this->apiCartService->enrichCartItems($cart);
        $subtotal = $this->apiCartService->getSubtotal($cart);
        $totalVat = $this->apiCartService->getTotalVat($cart);
        $total = $this->apiCartService->getTotal($cart);

        $response = response()->json(new CartResource([
            'items' => $cartItems,
            'subtotal' => $subtotal,
            'subtotal_formatted' => $this->moneyService->format($subtotal),
            'total_vat' => $totalVat,
            'total' => $total,
            'total_formatted' => $this->moneyService->format($total),
            'item_count' => $this->apiCartService->getItemCount($cart),
        ]));

        $token = $this->apiCartService->getOrCreateToken($request);
        if (! $request->header('X-Cart-Token')) {
            $response->header('X-Cart-Token', $token);
        }

        return $response;
    }

    /**
     * Remove item from cart.
     */
    public function destroy(Request $request, int $productId): JsonResponse
    {
        $productVariantId = $request->query('product_variant_id') ? (int) $request->query('product_variant_id') : null;
        $bundleSelections = null;
        if ($request->filled('bundle_selections')) {
            $decoded = json_decode($request->query('bundle_selections'), true);
            $bundleSelections = is_array($decoded) ? $decoded : null;
        }

        $cart = $this->apiCartService->removeItem($request, $productId, $productVariantId, $bundleSelections);

        $cartItems = $this->apiCartService->enrichCartItems($cart);
        $subtotal = $this->apiCartService->getSubtotal($cart);
        $totalVat = $this->apiCartService->getTotalVat($cart);
        $total = $this->apiCartService->getTotal($cart);

        $response = response()->json(new CartResource([
            'items' => $cartItems,
            'subtotal' => $subtotal,
            'subtotal_formatted' => $this->moneyService->format($subtotal),
            'total_vat' => $totalVat,
            'total' => $total,
            'total_formatted' => $this->moneyService->format($total),
            'item_count' => $this->apiCartService->getItemCount($cart),
        ]));

        $token = $this->apiCartService->getOrCreateToken($request);
        if (! $request->header('X-Cart-Token')) {
            $response->header('X-Cart-Token', $token);
        }

        return $response;
    }

    /**
     * Clear cart.
     */
    public function clear(Request $request): JsonResponse
    {
        $this->apiCartService->clear($request);

        $response = response()->json(new CartResource([
            'items' => [],
            'subtotal' => 0,
            'subtotal_formatted' => $this->moneyService->format(0),
            'total_vat' => 0,
            'total' => 0,
            'total_formatted' => $this->moneyService->format(0),
            'item_count' => 0,
        ]));

        $token = $this->apiCartService->getOrCreateToken($request);
        if (! $request->header('X-Cart-Token')) {
            $response->header('X-Cart-Token', $token);
        }

        return $response;
    }
}
