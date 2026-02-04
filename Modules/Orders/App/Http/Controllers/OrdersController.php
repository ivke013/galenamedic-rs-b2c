<?php

namespace Modules\Orders\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Services\OrderService;

/**
 * OrderController - Order CRUD operations
 * 
 * @package Modules\Orders\App\Http\Controllers
 */
class OrdersController extends Controller
{
    /**
     * OrderService instance
     * 
     * @var OrderService
     */
    protected OrderService $orderService;

    /**
     * OrdersController constructor
     * 
     * @param OrderService $orderService
     */
    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Display a listing of orders
     * 
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $orders = Order::with('items')->paginate(20);
        return view('orders::index', compact('orders'));
    }

    /**
     * Display the specified order
     * 
     * @param Order $order Order instance
     * @return \Illuminate\View\View
     */
    public function show(Order $order)
    {
        $order->load('items');
        return view('orders::show', compact('order'));
    }

    /**
     * Update order status
     * 
     * @param Request $request
     * @param Order $order Order instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|string|in:pending,processing,shipped,delivered,cancelled',
        ]);

        $this->orderService->updateStatus($order, $request->status);

        return redirect()->back()->with('success', 'Order status updated');
    }

    /**
     * Cancel order
     * 
     * @param Request $request
     * @param Order $order Order instance
     * @return \Illuminate\Http\RedirectResponse
     */
    public function cancel(Request $request, Order $order)
    {
        $this->orderService->cancel($order, $request->input('reason'));

        return redirect()->back()->with('success', 'Order cancelled');
    }
}
