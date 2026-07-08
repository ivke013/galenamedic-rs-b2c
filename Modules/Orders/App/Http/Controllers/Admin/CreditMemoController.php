<?php

namespace Modules\Orders\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;
use Modules\Inventory\App\Models\Warehouse;
use Modules\Orders\App\Models\CreditMemo;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Services\CreditMemoService;
use Modules\Store\App\Models\Store;

class CreditMemoController extends Controller
{
    public function __construct(
        protected CreditMemoService $creditMemoService
    ) {}

    /**
     * List all credit memos.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', CreditMemo::class);

        $query = CreditMemo::query()->with(['order.store', 'order.linkedCustomer.customerGroup']);

        if ($request->filled('order_id')) {
            $query->where('order_id', $request->order_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereRaw('COALESCE(issued_at, created_at) >= ?', [$request->date_from]);
        }
        if ($request->filled('date_to')) {
            $query->whereRaw('COALESCE(issued_at, created_at) <= ?', [$request->date_to.' 23:59:59']);
        }

        $perPage = max(5, min(100, (int) ($request->per_page ?? 15)));
        $creditMemos = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('orders::admin.credit-memos.index', [
            'creditMemos' => $creditMemos,
            'stores' => $stores,
            'filters' => $request->only(['order_id', 'status', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    /**
     * Show create form (select order first).
     */
    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', CreditMemo::class);

        $orderId = $request->get('order_id');
        $rmaId = $request->get('rma_id');
        $rma = null;

        if ($rmaId) {
            $rma = \Modules\Rma\App\Models\RmaReturn::with(['order.items.product', 'order.store', 'order.invoices', 'order.linkedCustomer', 'items'])->find($rmaId);
            if ($rma && $rma->status === \Modules\Rma\App\Models\RmaReturn::STATUS_RECEIVED) {
                $order = $rma->order;
            } else {
                $rma = null;
                $order = $orderId ? Order::with(['items.product', 'store', 'invoices', 'linkedCustomer'])->find($orderId) : null;
            }
        } else {
            $order = $orderId ? Order::with(['items.product', 'store', 'invoices', 'linkedCustomer'])->find($orderId) : null;
        }

        // Magento logic: Credit memo requires issued invoice. Redirect if order has none.
        if ($order && ! $order->invoices()->where('status', \Modules\Orders\App\Models\Invoice::STATUS_ISSUED)->exists()) {
            return Redirect::route('orders.admin.show', $order)->withFragment('invoices')
                ->with('error', __('orders::orders.credit_memo_requires_invoice'));
        }

        // Only orders with at least one issued invoice can have a credit memo (Order → Invoice → Credit Memo)
        $ordersWithInvoice = Order::query()
            ->with('items')
            ->whereNotNull('placed_at')
            ->whereHas('invoices', fn ($q) => $q->where('status', \Modules\Orders\App\Models\Invoice::STATUS_ISSUED))
            ->orderByDesc('placed_at')
            ->limit(100)
            ->get();

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->when($order?->store_id, fn ($q) => $q->where('store_id', $order->store_id))
            ->orderBy('name')
            ->get();

        return view('orders::admin.credit-memos.create', [
            'order' => $order,
            'orders' => $ordersWithInvoice,
            'warehouses' => $warehouses,
            'rma' => $rma,
        ]);
    }

    /**
     * Store credit memo (draft).
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', CreditMemo::class);

        $returnToStock = $request->boolean('return_to_stock', true);

        $rules = [
            'order_id' => 'required|exists:orders,id',
            'items' => 'required|array',
            'items.*' => 'integer|min:0',
            'return_to_stock' => 'boolean',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'discount_total' => 'nullable|numeric|min:0',
            'shipping_refund' => 'nullable|numeric|min:0',
            'adjustment_refund' => 'nullable|numeric|min:0',
            'adjustment_fee' => 'nullable|numeric|min:0',
            'comment' => 'nullable|string|max:2000',
            'refund_method' => 'nullable|in:online,offline,store_credit',
            'rma_return_id' => 'nullable|exists:rma_returns,id',
            'send_email' => 'boolean',
        ];

        if ($returnToStock) {
            $rules['warehouse_id'] = 'required|exists:warehouses,id';
        }

        $request->validate($rules);

        $order = Order::findOrFail($request->order_id);
        $items = array_filter($request->input('items', []), fn ($qty) => (int) $qty > 0);

        if (empty($items)) {
            return redirect()->back()
                ->withInput()
                ->withErrors(['items' => __('orders::orders.select_at_least_one_item_hint')]);
        }

        $toMinor = fn ($v) => (int) round(((float) ($v ?? 0)) * 100);

        $rmaReturnId = $request->filled('rma_return_id') ? (int) $request->rma_return_id : null;

        try {
            $creditMemo = $this->creditMemoService->createCreditMemo(
                $order,
                $items,
                $returnToStock,
                $request->filled('warehouse_id') ? (int) $request->warehouse_id : null,
                $toMinor($request->input('discount_total')),
                $toMinor($request->input('shipping_refund')),
                $toMinor($request->input('adjustment_refund')),
                $toMinor($request->input('adjustment_fee')),
                $request->input('comment'),
                $request->input('refund_method'),
                $request->boolean('send_email', false),
                $rmaReturnId
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->withInput()->withErrors(['form' => $e->getMessage()]);
        }

        return redirect()->route('orders.admin.credit-memos.show', $creditMemo)->with('success', __('orders::orders.credit_memo_created'));
    }

    /**
     * Show credit memo.
     */
    public function show(CreditMemo $creditMemo): View
    {
        $this->authorize('view', $creditMemo);

        $creditMemo->load(['items.orderItem.product', 'order.linkedCustomer', 'warehouse', 'rmaReturn']);

        return view('orders::admin.credit-memos.show', [
            'creditMemo' => $creditMemo,
        ]);
    }

    /**
     * Print single credit memo (opens in new window for print).
     */
    public function print(CreditMemo $creditMemo): View
    {
        $this->authorize('view', $creditMemo);

        $creditMemo->load(['items.orderItem', 'order.linkedCustomer', 'warehouse']);

        return view('orders::admin.credit-memos.print', [
            'creditMemo' => $creditMemo,
        ]);
    }

    /**
     * Issue credit memo.
     */
    public function issue(CreditMemo $creditMemo): RedirectResponse
    {
        $this->authorize('update', $creditMemo);

        if ($creditMemo->status !== CreditMemo::STATUS_DRAFT) {
            return redirect()->back()->with('error', __('orders::orders.credit_memo_already_issued'));
        }

        $this->creditMemoService->issue($creditMemo);

        return redirect()->route('orders.admin.credit-memos.show', $creditMemo)->with('success', __('orders::orders.credit_memo_issued'));
    }

    /**
     * Void issued credit memo.
     */
    public function void(CreditMemo $creditMemo): RedirectResponse
    {
        $this->authorize('update', $creditMemo);

        if ($creditMemo->status !== CreditMemo::STATUS_ISSUED) {
            return redirect()->back()->with('error', __('orders::orders.credit_memo_cannot_void'));
        }

        try {
            $this->creditMemoService->void($creditMemo);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.admin.credit-memos.show', $creditMemo)->with('success', __('orders::orders.credit_memo_voided'));
    }

    /**
     * Bulk print: show print view for selected credit memos (issued only).
     */
    public function bulkPrint(Request $request): View|RedirectResponse
    {
        $this->authorize('viewAny', CreditMemo::class);

        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));
        if (empty($ids)) {
            return redirect()->route('orders.admin.credit-memos.index')
                ->with('error', __('orders::orders.bulk_select_required'));
        }

        $creditMemos = CreditMemo::with(['items.orderItem', 'order.linkedCustomer', 'warehouse'])
            ->whereIn('id', $ids)
            ->where('status', CreditMemo::STATUS_ISSUED)
            ->orderBy('number')
            ->get();

        return view('orders::admin.credit-memos.bulk-print', [
            'creditMemos' => $creditMemos,
        ]);
    }
}
