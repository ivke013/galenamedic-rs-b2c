<?php

namespace Modules\Cart\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Cart\App\Services\CartService;
use App\Services\Core\MoneyService;
use Modules\Catalog\App\Models\Product;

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
        $subtotal = $this->cartService->getSubtotal();
        $totalVat = $this->cartService->getTotalVat();
        $total = $this->cartService->getTotal();

        return view('cart::index', compact('cart', 'subtotal', 'totalVat', 'total'));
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

        $this->cartService->addItem(
            (int) $request->product_id,
            $request->quantity,
            $priceInSmallestUnit,
            $request->vat_rate ?? 0,
            $request->product_variant_id ? (int) $request->product_variant_id : null,
            $productType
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
        ]);

        $this->cartService->updateQuantity(
            $productId,
            $request->quantity,
            $request->product_variant_id ? (int) $request->product_variant_id : null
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
        $this->cartService->removeItem(
            $productId,
            $productVariantId ? (int) $productVariantId : null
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
