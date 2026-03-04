<?php

namespace Modules\Orders\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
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

        $query = CreditMemo::query()->with(['order.linkedCustomer']);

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
            $query->whereRaw('COALESCE(issued_at, created_at) <= ?', [$request->date_to . ' 23:59:59']);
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
    public function create(Request $request): View
    {
        $this->authorize('create', CreditMemo::class);

        $orderId = $request->get('order_id');
        $order = $orderId ? Order::with(['items.product', 'store'])->find($orderId) : null;

        $warehouses = Warehouse::query()
            ->where('is_active', true)
            ->when($order?->store_id, fn ($q) => $q->where('store_id', $order->store_id))
            ->orderBy('name')
            ->get();

        return view('orders::admin.credit-memos.create', [
            'order' => $order,
            'orders' => Order::query()->with('items')->whereNotNull('placed_at')->orderByDesc('placed_at')->limit(100)->get(),
            'warehouses' => $warehouses,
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
            'discount_total' => 'nullable|integer|min:0',
            'shipping_refund' => 'nullable|integer|min:0',
        ];

        if ($returnToStock) {
            $rules['warehouse_id'] = 'required|exists:warehouses,id';
        }

        $request->validate($rules);

        $order = Order::findOrFail($request->order_id);
        $items = array_filter($request->input('items', []), fn ($qty) => $qty > 0);

        if (empty($items)) {
            return redirect()->back()->with('error', __('orders::orders.select_at_least_one_item'));
        }

        try {
            $creditMemo = $this->creditMemoService->createCreditMemo(
                $order,
                $items,
                $returnToStock,
                $request->filled('warehouse_id') ? (int) $request->warehouse_id : null,
                (int) ($request->input('discount_total') ?? 0),
                (int) ($request->input('shipping_refund') ?? 0)
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('orders.admin.credit-memos.show', $creditMemo)->with('success', __('orders::orders.credit_memo_created'));
    }

    /**
     * Show credit memo.
     */
    public function show(CreditMemo $creditMemo): View
    {
        $this->authorize('view', $creditMemo);

        $creditMemo->load(['items.orderItem.product', 'order.linkedCustomer', 'warehouse']);

        return view('orders::admin.credit-memos.show', [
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
}
