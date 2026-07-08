<?php

namespace Modules\Rma\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Orders\App\Models\Order;
use Modules\Rma\App\Models\RmaReturn;
use Modules\Rma\App\Services\RmaService;
use Modules\Store\App\Models\Store;

class RmaController extends Controller
{
    public function __construct(
        protected RmaService $rmaService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', RmaReturn::class);

        $query = RmaReturn::query()->with(['order.linkedCustomer']);

        if ($request->filled('order_id')) {
            $query->where('order_id', $request->order_id);
        }
        if ($request->filled('store_id')) {
            $query->whereHas('order', fn ($q) => $q->where('store_id', $request->store_id));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = max(5, min(100, (int) ($request->per_page ?? 15)));
        $rmaReturns = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('rma::admin.index', [
            'rmaReturns' => $rmaReturns,
            'stores' => $stores,
            'filters' => $request->only(['order_id', 'store_id', 'status', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', RmaReturn::class);

        $orderId = $request->get('order_id');
        $order = $orderId ? Order::with(['items.product', 'store', 'linkedCustomer'])->find($orderId) : null;

        return view('rma::admin.create', [
            'order' => $order,
            'orders' => Order::query()->with('items')->whereNotNull('placed_at')->orderByDesc('placed_at')->limit(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', RmaReturn::class);

        $request->validate([
            'order_id' => 'required|exists:orders,id',
            'items' => 'required|array',
            'items.*' => 'integer|min:0',
            'reason' => 'nullable|string|max:100',
            'note' => 'nullable|string|max:2000',
        ]);

        $order = Order::findOrFail($request->order_id);
        $items = array_filter($request->input('items', []), fn ($qty) => $qty > 0);

        if (empty($items)) {
            return redirect()->back()->with('error', __('orders::orders.select_at_least_one_item'));
        }

        try {
            $rma = $this->rmaService->createRma($order, $items, $request->reason, $request->note);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('rma.admin.show', $rma)->with('success', __('rma::rma.rma_created'));
    }

    public function show(RmaReturn $rma): View
    {
        $this->authorize('view', $rma);

        $rma->load(['items.orderItem.product', 'order.linkedCustomer', 'creditMemo']);

        return view('rma::admin.show', [
            'rma' => $rma,
        ]);
    }

    public function approve(RmaReturn $rma): RedirectResponse
    {
        $this->authorize('update', $rma);

        $this->rmaService->approve($rma);

        return redirect()->route('rma.admin.show', $rma)->with('success', __('rma::rma.rma_approved'));
    }

    public function reject(RmaReturn $rma): RedirectResponse
    {
        $this->authorize('update', $rma);

        $this->rmaService->reject($rma);

        return redirect()->route('rma.admin.show', $rma)->with('success', __('rma::rma.rma_rejected'));
    }

    public function markReceived(Request $request, RmaReturn $rma): RedirectResponse
    {
        $this->authorize('update', $rma);

        $qtyReceived = $request->input('qty_received', []);

        try {
            $this->rmaService->markReceived($rma, $qtyReceived);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('rma.admin.show', $rma)->with('success', __('rma::rma.rma_received'));
    }
}
