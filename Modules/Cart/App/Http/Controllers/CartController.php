<?php

namespace Modules\Cart\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Cart\App\Services\CartService;
use App\Services\Core\MoneyService;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;

/**
 * CartController - Cart operations
 * 
 * @package Modules\Cart\App\Http\Controllers
 */
class CartController extends Controller
{
    /**
     * CartService instance
     * 
     * @var CartService
     */
    protected CartService $cartService;

    /**
     * MoneyService instance
     * 
     * @var MoneyService
     */
    protected MoneyService $moneyService;

    /**
     * CartController constructor
     * 
     * @param CartService $cartService
     * @param MoneyService $moneyService
     */
    public function __construct(CartService $cartService, MoneyService $moneyService)
    {
        $this->cartService = $cartService;
        $this->moneyService = $moneyService;
    }

    /**
     * Display cart
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $cart = $this->cartService->getCart();
        $cartItems = $this->enrichCartItems($cart);
        $subtotal = $this->cartService->getSubtotal();
        $totalVat = $this->cartService->getTotalVat();
        $total = $this->cartService->getTotal();
        $subtotalFormatted = $this->moneyService->format($subtotal);
        $totalFormatted = $this->moneyService->format($total);

        return \Illuminate\Support\Facades\View::first(['theme::cart', 'cart::index'], compact('cart', 'cartItems', 'subtotal', 'totalVat', 'total', 'subtotalFormatted', 'totalFormatted'));
    }

    /**
     * Enrich cart items with product names and bundle selection labels
     *
     * @param array $cart
     * @return array
     */
    protected function enrichCartItems(array $cart): array
    {
        $items = [];
        foreach ($cart as $idx => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $product = $productId ? Product::find($productId) : null;
            $name = $product ? $product->getName() : ('#' . $productId);
            $price = (int) ($item['price'] ?? 0);
            $qty = (int) ($item['quantity'] ?? 1);
            $row = array_merge($item, [
                'index' => $idx,
                'product_name' => $name,
                'price_formatted' => $this->moneyService->format($price),
                'line_total_formatted' => $this->moneyService->format($price * $qty),
            ]);
            $selections = $item['bundle_selections'] ?? null;
            if ($selections && is_array($selections)) {
                $children = [];
                foreach ($selections as $sel) {
                    $childId = (int) ($sel['product_id'] ?? 0);
                    $variantId = isset($sel['product_variant_id']) ? (int) $sel['product_variant_id'] : null;
                    $qty = (int) ($sel['qty'] ?? 1);
                    $childProduct = $childId ? Product::find($childId) : null;
                    $baseName = $childProduct ? $childProduct->getName() : ('#' . $childId);
                    if ($variantId && $childProduct) {
                        $variant = ProductVariant::find($variantId);
                        $children[] = ['name' => $variant ? ($baseName . ' — ' . $variant->sku) : $baseName, 'qty' => $qty];
                    } else {
                        $children[] = ['name' => $baseName, 'qty' => $qty];
                    }
                }
                $row['bundle_children'] = $children;
            } else {
                $row['bundle_children'] = [];
            }
            $items[] = $row;
        }
        return $items;
    }

    /**
     * Add item to cart (POST /cart)
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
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

        $productType = null;
        $product = Product::find((int) $request->product_id);
        if ($product) {
            if ($request->product_variant_id) {
                $productType = 'simple';
            } else {
                $productType = $product->type ?? 'simple';
            }
        }

        $bundleSelections = null;
        if ($request->filled('bundle_selections')) {
            $decoded = json_decode($request->bundle_selections, true);
            $bundleSelections = is_array($decoded) ? $decoded : null;
        }

        $this->cartService->addItem(
            (int) $request->product_id,
            $request->quantity,
            $priceInSmallestUnit,
            $request->vat_rate ?? 0,
            $request->product_variant_id ? (int) $request->product_variant_id : null,
            $productType,
            $bundleSelections
        );

        return redirect()->back()->with('success', 'Item added to cart');
    }

    /**
     * Update item quantity
     * 
     * @param Request $request
     * @param int $productId Product ID
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, int $productId)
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
        $this->cartService->updateQuantity(
            $productId,
            $request->quantity,
            $request->product_variant_id ? (int) $request->product_variant_id : null,
            $bundleSelections
        );

        return redirect()->back()->with('success', 'Cart updated');
    }

    /**
     * Remove item from cart
     *
     * @param int $productId Product ID
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy(Request $request, int $productId)
    {
        $productVariantId = $request->query('product_variant_id');
        $bundleSelections = null;
        if ($request->filled('bundle_selections')) {
            $decoded = json_decode($request->query('bundle_selections'), true);
            $bundleSelections = is_array($decoded) ? $decoded : null;
        }
        $this->cartService->removeItem(
            $productId,
            $productVariantId ? (int) $productVariantId : null,
            $bundleSelections
        );

        return redirect()->back()->with('success', 'Item removed from cart');
    }

    /**
     * Clear cart
     * 
     * @return \Illuminate\Http\RedirectResponse
     */
    public function clear()
    {
        $this->cartService->clear();

        return redirect()->back()->with('success', 'Cart cleared');
    }
}
