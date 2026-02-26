<?php

namespace Modules\Orders\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Services\OrderService;
use Modules\Store\App\Models\Store;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService
    ) {
        $this->authorizeResource(Order::class, 'order');
    }

    /**
     * @return View|StreamedResponse
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::query()->with(['store', 'linkedCustomer', 'items']);

        if ($request->input('archived') === '1') {
            $query->archived();
        } else {
            $query->notArchived();
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('placed_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('placed_at', '<=', $request->date_to);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }
        if ($request->filled('shipment_status')) {
            $query->where('shipment_status', $request->shipment_status);
        }
        if ($request->filled('order_number')) {
            $query->where('order_number', 'like', '%' . $request->order_number . '%');
        }

        $sort = $request->input('sort', 'placed_at');
        $dir = $request->input('dir', 'desc');
        if (in_array($sort, ['order_number', 'status', 'placed_at', 'total', 'store_id'], true)) {
            $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');
        }

        if ($request->input('export') === 'csv') {
            return $this->exportCsv($query->limit(10000)->get());
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = min(max($perPage, 10), 100);
        $orders = $query->paginate($perPage)->withQueryString();

        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('orders::admin.orders.index', [
            'orders' => $orders,
            'stores' => $stores,
            'filters' => $request->only(['status', 'store_id', 'date_from', 'date_to', 'payment_status', 'shipment_status', 'order_number', 'per_page', 'sort', 'dir', 'archived']),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load([
            'store', 'linkedCustomer', 'items', 'orderAddresses', 'orderStatusHistories', 'invoices.items', 'shipments.items', 'shipments.events', 'payments',
        ]);

        return view('orders::admin.orders.show', ['order' => $order]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);
        $request->validate([
            'status' => 'required|string|in:pending,processing,shipped,delivered,cancelled',
            'note' => 'nullable|string|max:1000',
        ]);
        $this->orderService->updateStatus($order, $request->status, $request->note);
        return redirect()->back()->with('success', __('orders::orders.status_updated'));
    }

    public function addNote(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('addNote', $order);
        $request->validate(['note' => 'required|string|max:1000']);
        $this->orderService->addNoteToHistory($order, $request->note);
        return redirect()->back()->with('success', __('orders::orders.note_added'));
    }

    /**
     * Bulk hold selected orders.
     */
    public function bulkHold(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $ids = $this->getBulkIds($request);
        if ($ids === null) {
            return redirect()->back()->with('error', __('orders::orders.bulk_select_required'));
        }
        $count = 0;
        foreach (Order::whereIn('id', $ids)->get() as $order) {
            if (!$order->on_hold && !in_array($order->status, [Order::STATUS_CANCELLED])) {
                $this->orderService->hold($order, 'Bulk hold');
                $count++;
            }
        }
        return redirect()->back()->with('success', __('orders::orders.bulk_held', ['count' => $count]));
    }

    /**
     * Bulk unhold selected orders.
     */
    public function bulkUnhold(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $ids = $this->getBulkIds($request);
        if ($ids === null) {
            return redirect()->back()->with('error', __('orders::orders.bulk_select_required'));
        }
        $count = 0;
        foreach (Order::whereIn('id', $ids)->get() as $order) {
            if ($order->on_hold) {
                $this->orderService->unhold($order, 'Bulk unhold');
                $count++;
            }
        }
        return redirect()->back()->with('success', __('orders::orders.bulk_unheld', ['count' => $count]));
    }

    /**
     * Bulk move to archive.
     */
    public function bulkMoveToArchive(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $ids = $this->getBulkIds($request);
        if ($ids === null) {
            return redirect()->back()->with('error', __('orders::orders.bulk_select_required'));
        }
        $count = 0;
        foreach (Order::whereIn('id', $ids)->get() as $order) {
            if (!$order->archived_at) {
                $this->orderService->moveToArchive($order, 'Bulk move to archive');
                $count++;
            }
        }
        return redirect()->back()->with('success', __('orders::orders.bulk_archived', ['count' => $count]));
    }

    /**
     * Bulk print - open print view (invoices, packing slips, etc.).
     */
    public function bulkPrint(Request $request, string $type): View|RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $ids = $this->getBulkIds($request);
        if ($ids === null) {
            return redirect()->back()->with('error', __('orders::orders.bulk_select_required'));
        }
        $orders = Order::with(['store', 'linkedCustomer', 'items', 'invoices.items', 'shipments.items'])
            ->whereIn('id', $ids)
            ->orderBy('order_number')
            ->get();
        $validTypes = ['invoices', 'packing_slips', 'credit_memos', 'all', 'shipping_labels'];
        if (!in_array($type, $validTypes)) {
            return redirect()->back()->with('error', 'Invalid print type');
        }
        return view('orders::admin.orders.bulk-print', [
            'orders' => $orders,
            'printType' => $type,
        ]);
    }

    protected function getBulkIds(Request $request): ?array
    {
        $ids = $request->input('ids', []);
        if (empty($ids)) {
            return null;
        }
        return array_values(array_filter(array_map('intval', (array) $ids)));
    }

    /**
     * Bulk cancel selected orders.
     */
    public function bulkCancel(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $ids = $this->getBulkIds($request);
        if ($ids === null) {
            return redirect()->back()->with('error', __('orders::orders.bulk_select_required'));
        }
        $count = 0;
        foreach (Order::whereIn('id', $ids)->get() as $order) {
            if ($order->canBeCancelled()) {
                $this->orderService->cancel($order, 'Bulk cancel');
                $count++;
            }
        }
        return redirect()->back()->with('success', __('orders::orders.bulk_cancelled', ['count' => $count]));
    }

    /**
     * Bulk mark as paid (COD).
     */
    public function bulkMarkAsPaid(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Order::class);
        $ids = $this->getBulkIds($request);
        if ($ids === null) {
            return redirect()->back()->with('error', __('orders::orders.bulk_select_required'));
        }
        $count = 0;
        foreach (Order::whereIn('id', $ids)->get() as $order) {
            if (($order->payment_status ?? 'pending') !== 'paid') {
                $this->orderService->markAsPaid($order, 'Bulk mark as paid (COD)');
                $count++;
            }
        }
        return redirect()->back()->with('success', __('orders::orders.bulk_marked_paid', ['count' => $count]));
    }

    /**
     * Bulk export selected orders as CSV.
     */
    public function bulkExport(Request $request)
    {
        $this->authorize('viewAny', Order::class);
        $ids = $this->getBulkIds($request);
        if ($ids === null) {
            return redirect()->back()->with('error', __('orders::orders.bulk_select_required'));
        }
        $orders = Order::with(['store', 'linkedCustomer'])->whereIn('id', $ids)->limit(10000)->get();
        return $this->exportCsv($orders);
    }

    protected function exportCsv($orders)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="orders-' . date('Y-m-d-His') . '.csv"',
        ];
        $callback = function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['order_number', 'status', 'source', 'placed_at', 'total', 'currency', 'payment_status', 'shipment_status']);
            foreach ($orders as $o) {
                fputcsv($out, [
                    $o->order_number,
                    $o->status,
                    $o->source ?? 'web',
                    $o->placed_at?->format('Y-m-d H:i'),
                    $o->total,
                    $o->currency ?? 'RSD',
                    $o->payment_status,
                    $o->shipment_status,
                ]);
            }
            fclose($out);
        };
        return Response::stream($callback, 200, $headers);
    }
}
