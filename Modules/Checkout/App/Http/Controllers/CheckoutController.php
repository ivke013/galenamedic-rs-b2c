<?php

namespace Modules\Checkout\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Checkout\App\Services\CheckoutService;
use Modules\Checkout\App\Models\Customer;
use Modules\Checkout\App\Models\Address;

/**
 * CheckoutController - Checkout flow (steps)
 * 
 * @package Modules\Checkout\App\Http\Controllers
 */
class CheckoutController extends Controller
{
    /**
     * CheckoutService instance
     * 
     * @var CheckoutService
     */
    protected CheckoutService $checkoutService;

    /**
     * CheckoutController constructor
     * 
     * @param CheckoutService $checkoutService
     */
    public function __construct(CheckoutService $checkoutService)
    {
        $this->checkoutService = $checkoutService;
    }

    /**
     * Display checkout page
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $checkoutData = $this->checkoutService->start(auth()->id());
        return view('checkout::index', compact('checkoutData'));
    }

    /**
     * Process checkout
     * 
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'customer.name' => 'required|string',
            'customer.email' => 'required|email',
            'billing_address' => 'required|array',
            'shipping_address' => 'nullable|array',
        ]);

        // Create customer snapshot
        $customer = auth()->check()
            ? Customer::fromUser(auth()->user())
            : Customer::guest($request->customer);

        // Create address snapshots
        $billingAddress = Address::billing($request->billing_address);
        $shippingAddress = $request->has('shipping_address')
            ? Address::shipping($request->shipping_address)
            : null;

        $orderId = $this->checkoutService->process($customer, $billingAddress, $shippingAddress);

        return redirect()->route('orders.show', $orderId)->with('success', 'Order placed successfully');
    }
}
