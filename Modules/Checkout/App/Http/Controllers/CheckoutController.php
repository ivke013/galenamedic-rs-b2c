<?php

namespace Modules\Checkout\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\Core\MoneyService;
use Illuminate\Http\Request;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Checkout\App\Models\Address;
use Modules\Checkout\App\Models\Customer;
use Modules\Checkout\App\Services\CheckoutService;

/**
 * CheckoutController - Checkout flow (steps)
 */
class CheckoutController extends Controller
{
    protected CheckoutService $checkoutService;

    protected MoneyService $moneyService;

    public function __construct(CheckoutService $checkoutService, MoneyService $moneyService)
    {
        $this->checkoutService = $checkoutService;
        $this->moneyService = $moneyService;
    }

    /**
     * Display checkout page
     *
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function index()
    {
        try {
            $checkoutData = $this->checkoutService->start(auth()->id());
        } catch (\Exception $e) {
            return redirect()->route('cart.index')->with('info', __('checkout::checkout.cart_empty'));
        }

        $checkoutData['cartItems'] = $this->enrichCartItems($checkoutData['cart'] ?? []);
        $checkoutData['subtotalFormatted'] = $this->moneyService->format($checkoutData['subtotal'] ?? 0);
        $checkoutData['totalFormatted'] = $this->moneyService->format($checkoutData['total'] ?? 0);

        return \Illuminate\Support\Facades\View::first(
            ['theme::checkout', 'checkout::index'],
            array_merge(compact('checkoutData'), ['pageType' => 'checkout'])
        );
    }

    protected function enrichCartItems(array $cart): array
    {
        $items = [];
        foreach ($cart as $idx => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $product = $productId ? Product::find($productId) : null;
            $name = $product ? $product->getName() : ('#'.$productId);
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
                    $childQty = (int) ($sel['qty'] ?? 1);
                    $childProduct = $childId ? Product::find($childId) : null;
                    $baseName = $childProduct ? $childProduct->getName() : ('#'.$childId);
                    if ($variantId && $childProduct) {
                        $variant = ProductVariant::find($variantId);
                        $children[] = ['name' => $variant ? ($baseName.' — '.$variant->sku) : $baseName, 'qty' => $childQty];
                    } else {
                        $children[] = ['name' => $baseName, 'qty' => $childQty];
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
     * Order confirmation page (for guests).
     *
     * @return \Illuminate\View\View
     */
    public function success(string $order_number)
    {
        $order = \Modules\Orders\App\Models\Order::query()
            ->where('order_number', $order_number)
            ->with(['items.product'])
            ->firstOrFail();

        return \Illuminate\Support\Facades\View::first(
            ['theme::checkout-success', 'checkout::success'],
            ['order' => $order]
        );
    }

    /**
     * Process checkout
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer.name' => 'required|string|max:255',
            'customer.email' => 'required|email',
            'customer.phone' => 'nullable|string|max:50',
            'billing_address' => 'required|array',
            'billing_address.first_name' => 'required|string|max:100',
            'billing_address.last_name' => 'required|string|max:100',
            'billing_address.street' => 'required|string|max:255',
            'billing_address.city' => 'required|string|max:100',
            'billing_address.zip' => 'nullable|string|max:20',
            'billing_address.country' => 'nullable|string|max:100',
            'billing_address.phone' => 'nullable|string|max:50',
            'shipping_address' => 'nullable|array',
        ]);

        $customer = auth()->check()
            ? Customer::fromUser(auth()->user())
            : Customer::guest(array_merge($request->customer, [
                'first_name' => $request->billing_address['first_name'] ?? null,
                'last_name' => $request->billing_address['last_name'] ?? null,
            ]));

        $billingAddress = Address::billing($request->billing_address);

        $shippingAddress = null;
        if ($request->boolean('same_as_billing')) {
            $shippingAddress = Address::shipping($request->billing_address);
        } elseif ($request->filled('shipping_address.street')) {
            $shippingData = array_merge(
                ['first_name' => '', 'last_name' => '', 'street' => '', 'city' => '', 'zip' => '', 'country' => '', 'phone' => '', 'company' => ''],
                $request->billing_address,
                $request->shipping_address
            );
            $shippingAddress = Address::shipping($shippingData);
        }

        $order = $this->checkoutService->process($customer, $billingAddress, $shippingAddress);

        return redirect()->route('checkout.success', $order->order_number)
            ->with('success', __('checkout::checkout.order_placed', ['number' => $order->order_number]));
    }
}
