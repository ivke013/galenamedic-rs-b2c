<?php

namespace Modules\Orders\App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Orders\App\Models\Invoice;
use Modules\Orders\App\Models\Order;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Order::query()->with(['items', 'invoices', 'shipments.events']);

        if ($user && ! $user->hasRole('Super Admin')) {
            $query->where(function ($q) use ($user) {
                $q->where('customer->email', $user->email)
                    ->orWhereHas('linkedCustomer', fn ($q) => $q->where('user_id', $user->id));
            });
        }

        $statusFilter = $request->get('status', 'all');
        $statusMap = [
            'processing' => Order::STATUS_PROCESSING,
            'delivering' => Order::STATUS_SHIPPED,
            'completed' => Order::STATUS_DELIVERED,
            'cancelled' => Order::STATUS_CANCELLED,
        ];
        if ($statusFilter !== 'all' && isset($statusMap[$statusFilter])) {
            $query->where('status', $statusMap[$statusFilter]);
        }

        $orders = $query->orderByDesc('placed_at')->paginate(10)->withQueryString();

        return \Illuminate\Support\Facades\View::first(
            ['account.orders.index', 'orders::front.account.orders.index'],
            ['orders' => $orders, 'statusFilter' => $statusFilter]
        );
    }

    public function show(Request $request, string $order_number): View
    {
        $order = Order::query()
            ->where('order_number', $order_number)
            ->with(['items', 'invoices.items', 'shipments.items', 'shipments.events', 'orderStatusHistories'])
            ->firstOrFail();

        $user = $request->user();
        if ($user && ! $user->hasRole('Super Admin')) {
            $email = is_array($order->customer) ? ($order->customer['email'] ?? null) : null;
            if ($email !== $user->email) {
                abort(403);
            }
        }

        return view('orders::front.account.orders.show', ['order' => $order]);
    }

    /**
     * Download invoice PDF (customer must own the order).
     */
    public function downloadInvoice(Request $request, string $order_number, Invoice $invoice): StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $order = Order::query()->where('order_number', $order_number)->firstOrFail();
        if ($invoice->order_id !== $order->id) {
            abort(404);
        }
        $user = $request->user();
        if ($user && ! $user->hasRole('Super Admin')) {
            $email = is_array($order->customer) ? ($order->customer['email'] ?? null) : null;
            if ($email !== $user->email) {
                abort(403);
            }
        }
        if ($invoice->pdf_path && Storage::disk('local')->exists($invoice->pdf_path)) {
            return Storage::disk('local')->download(
                $invoice->pdf_path,
                'invoice-'.$invoice->number.'.pdf',
                ['Content-Type' => 'application/pdf']
            );
        }

        return redirect()->route('account.orders.show', $order_number)->with('info', __('orders::orders.pdf_not_generated'));
    }
}
