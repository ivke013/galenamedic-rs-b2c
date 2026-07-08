<?php

namespace Modules\Orders\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Core\MoneyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Product;
use Modules\Core\App\Entities\Country;
use Modules\Customer\App\Models\Customer;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Services\OrderService;
use Modules\Payments\App\Models\Payment;
use Modules\Store\App\Models\Store;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected MoneyService $moneyService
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
            $query->where('order_number', 'like', '%'.$request->order_number.'%');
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

    /**
     * Show form to create new order (admin).
     */
    public function create(Request $request): View
    {
        $this->authorize('create', Order::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $customers = Customer::query()->with('customerGroup')->orderBy('email')->limit(500)->get();
        $customer = $request->has('customer_id') ? Customer::find($request->customer_id) : null;
        $countries = class_exists(Country::class) ? Country::active()->sorted()->get() : collect();

        return view('orders::admin.orders.create', [
            'stores' => $stores,
            'customers' => $customers,
            'customer' => $customer,
            'countries' => $countries,
        ]);
    }

    /**
     * Store new order created from admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Order::class);

        $validated = $request->validate([
            'store_id' => 'required|exists:stores,id',
            'customer_id' => 'nullable|exists:customers,id',
            'customer_email' => 'required_without:customer_id|nullable|email',
            'customer_name' => 'nullable|string|max:255',
            'payment_method' => 'nullable|string|max:100',
            'shipping_method' => 'nullable|string|max:100',
            'order_comment' => 'nullable|string|max:2000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'shipping_cost' => 'nullable|numeric|min:0',
            'same_as_billing' => 'nullable|boolean',
        ]);

        $customerSnapshot = [];
        $billingAddress = $this->parseAddress($request->only(['billing_first_name', 'billing_last_name', 'billing_company', 'billing_street', 'billing_city', 'billing_zip', 'billing_country', 'billing_phone']), 'billing_');
        $shippingAddress = $request->boolean('same_as_billing')
            ? $billingAddress
            : $this->parseAddress($request->only(['shipping_first_name', 'shipping_last_name', 'shipping_company', 'shipping_street', 'shipping_city', 'shipping_zip', 'shipping_country', 'shipping_phone']), 'shipping_');

        if (! empty($validated['customer_id'])) {
            $customer = Customer::findOrFail($validated['customer_id']);
            $locale = config('app.fallback_locale', 'en');
            $customerSnapshot = [
                'email' => $customer->email,
                'name' => $customer->getFullName() ?: $customer->email,
                'first_name' => is_array($customer->first_name) ? ($customer->first_name[$locale] ?? $customer->first_name['en'] ?? '') : (string) $customer->first_name,
                'last_name' => is_array($customer->last_name) ? ($customer->last_name[$locale] ?? $customer->last_name['en'] ?? '') : (string) $customer->last_name,
                'phone' => $customer->phone,
            ];
            if (empty($billingAddress['street']) && $customer->billing_address) {
                $billingAddress = is_array($customer->billing_address) ? $customer->billing_address : [];
            }
            if (empty($shippingAddress['street']) && $customer->shipping_address) {
                $shippingAddress = is_array($customer->shipping_address) ? $customer->shipping_address : [];
            }
        } else {
            $customerSnapshot = [
                'email' => $request->customer_email ?? '',
                'name' => $request->customer_name ?: ($request->customer_email ?? 'Guest'),
                'first_name' => $billingAddress['first_name'] ?? '',
                'last_name' => $billingAddress['last_name'] ?? '',
                'phone' => $billingAddress['phone'] ?? '',
            ];
        }

        $items = [];
        $subtotal = 0;
        $totalVat = 0;
        foreach ($validated['items'] as $row) {
            $product = Product::findOrFail($row['product_id']);
            $qty = (int) $row['quantity'];
            $priceDecimal = (float) $row['price'];
            $priceMinor = $this->moneyService->toSmallestUnit($priceDecimal);
            $vatRate = (int) ($product->vat_rate ?? 0);
            $lineTotal = $this->moneyService->multiply($priceMinor, $qty);
            $vatAmount = $this->moneyService->calculateVat($lineTotal, $vatRate);
            $items[] = [
                'product_id' => $product->id,
                'product_variant_id' => null,
                'product_name' => $product->getName() ?? $product->name ?? 'Product',
                'product_sku' => $product->sku,
                'quantity' => $qty,
                'price' => $priceMinor,
                'vat_rate' => $vatRate,
            ];
            $subtotal += $lineTotal;
            $totalVat += $vatAmount;
        }

        $shippingCost = $this->moneyService->toSmallestUnit((float) ($request->shipping_cost ?? 0));
        $store = Store::findOrFail($validated['store_id']);

        $order = $this->orderService->create([
            'store_id' => $store->id,
            'customer' => $customerSnapshot,
            'billing_address' => $billingAddress,
            'shipping_address' => $shippingAddress,
            'items' => $items,
            'subtotal' => $subtotal,
            'total_vat' => $totalVat,
            'total' => $subtotal + $shippingCost,
            'shipping_cost' => $shippingCost,
            'currency' => $store->currency ?? 'RSD',
            'payment_method' => $request->payment_method,
            'shipping_method' => $request->shipping_method,
            'source' => 'admin',
        ]);

        if ($request->order_comment) {
            $this->orderService->addNoteToHistory($order, 'Order comment: '.$request->order_comment);
        }

        return redirect()->route('orders.admin.show', $order)->with('success', __('orders::orders.order_created', ['number' => $order->order_number]));
    }

    protected function parseAddress(array $input, string $prefix): array
    {
        $street = trim((string) ($input[$prefix.'street'] ?? $input['street'] ?? ''));

        return [
            'name_prefix' => (string) ($input[$prefix.'name_prefix'] ?? $input['name_prefix'] ?? ''),
            'first_name' => (string) ($input[$prefix.'first_name'] ?? $input['first_name'] ?? ''),
            'middle_name' => (string) ($input[$prefix.'middle_name'] ?? $input['middle_name'] ?? ''),
            'last_name' => (string) ($input[$prefix.'last_name'] ?? $input['last_name'] ?? ''),
            'name_suffix' => (string) ($input[$prefix.'name_suffix'] ?? $input['name_suffix'] ?? ''),
            'company' => (string) ($input[$prefix.'company'] ?? $input['company'] ?? ''),
            'street' => $street,
            'address' => $street,
            'city' => (string) ($input[$prefix.'city'] ?? $input['city'] ?? ''),
            'postcode' => (string) ($input[$prefix.'zip'] ?? $input['zip'] ?? ''),
            'zip' => (string) ($input[$prefix.'zip'] ?? $input['zip'] ?? ''),
            'country' => (string) ($input[$prefix.'country'] ?? $input['country'] ?? ''),
            'state' => (string) ($input[$prefix.'state'] ?? $input['state'] ?? ''),
            'phone' => (string) ($input[$prefix.'phone'] ?? $input['phone'] ?? ''),
            'fax' => (string) ($input[$prefix.'fax'] ?? $input['fax'] ?? ''),
            'vat_number' => (string) ($input[$prefix.'vat_number'] ?? $input['vat_number'] ?? ''),
        ];
    }

    public function show(Order $order): View
    {
        $order->load([
            'store', 'linkedCustomer', 'items.product.media', 'orderAddresses', 'orderStatusHistories', 'invoices.items', 'shipments.items', 'shipments.events', 'payments', 'creditMemos', 'rmaReturns',
        ]);

        return view('orders::admin.orders.show', ['order' => $order]);
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);
        $request->validate([
            'status' => 'required|string|in:pending,processing,shipped,delivered,returned,cancelled',
            'note' => 'nullable|string|max:1000',
        ]);
        $this->orderService->updateStatus($order, $request->status, $request->note);
        $tab = $request->input('tab', 'overview');

        return redirect()->to(route('orders.admin.show', $order).'#'.$tab)->with('success', __('orders::orders.status_updated'));
    }

    public function addNote(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('addNote', $order);
        $request->validate(['note' => 'required|string|max:1000']);
        $this->orderService->addNoteToHistory($order, $request->note);
        $tab = $request->input('tab', 'history');

        return redirect()->to(route('orders.admin.show', $order).'#'.$tab)->with('success', __('orders::orders.note_added'));
    }

    /**
     * Record a payment on the order (manual entry).
     */
    public function recordPayment(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);
        if (! class_exists(\Modules\Payments\App\Models\Payment::class)) {
            return redirect()->back()->with('error', 'Payments module not available.');
        }
        $request->validate([
            'gateway' => 'required|string|max:100',
            'amount' => 'required|numeric|min:0',
            'transaction_id' => 'nullable|string|max:255',
            'paid_at' => 'nullable|date',
        ]);
        $amount = $this->moneyService->toSmallestUnit((float) $request->amount);
        \Modules\Payments\App\Models\Payment::create([
            'order_id' => $order->id,
            'gateway' => $request->gateway,
            'status' => \Modules\Payments\App\Models\Payment::STATUS_PAID,
            'amount' => (int) $amount,
            'currency' => $order->currency ?? 'RSD',
            'transaction_id' => $request->transaction_id ?: null,
            'paid_at' => $request->filled('paid_at') ? $request->paid_at : now(),
        ]);
        if (($order->payment_status ?? 'pending') !== 'paid') {
            $this->orderService->markAsPaid($order, 'Payment recorded manually');
        }
        $tab = $request->input('tab', 'payment');

        return redirect()->to(route('orders.admin.show', $order).'#'.$tab)->with('success', __('orders::orders.payment_recorded'));
    }

    /**
     * Refund a payment.
     */
    public function refundPayment(Request $request, Order $order, Payment $payment): RedirectResponse
    {
        $this->authorize('update', $order);
        if ($payment->order_id !== (int) $order->id) {
            return redirect()->back()->with('error', __('orders::orders.payment_not_for_order'));
        }
        if ($payment->status !== Payment::STATUS_PAID) {
            return redirect()->back()->with('error', __('orders::orders.payment_already_refunded'));
        }
        if (! class_exists(\Modules\Payments\App\Services\PaymentService::class)) {
            return redirect()->back()->with('error', 'Payments module not available.');
        }
        try {
            $paymentService = app(\Modules\Payments\App\Services\PaymentService::class);
            $paymentService->refund(
                $payment->id,
                $order->id,
                $payment->gateway ?? 'cash_on_delivery',
                $payment->transaction_id ?? (string) $payment->id,
                null
            );
            $order->refresh();
            $hasNonRefunded = $order->payments()->where('status', '!=', Payment::STATUS_REFUNDED)->exists();
            if (! $hasNonRefunded) {
                $order->update([
                    'payment_status' => 'refunded',
                    'status' => Order::STATUS_RETURNED,
                ]);
                $this->orderService->recordAction($order, 'payment_refunded', __('orders::orders.full_refund_recorded'));
            }
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
        $tab = $request->input('tab', 'payment');

        return redirect()->to(route('orders.admin.show', $order).'#'.$tab)->with('success', __('orders::orders.payment_refunded'));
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
            if (! $order->on_hold && ! in_array($order->status, [Order::STATUS_CANCELLED])) {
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
            if (! $order->archived_at) {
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
        $orders = Order::with([
            'store', 'linkedCustomer', 'items', 'invoices.items', 'shipments.items',
            'creditMemos' => fn ($q) => $q->where('status', 'issued')->with('items.orderItem'),
        ])
            ->whereIn('id', $ids)
            ->orderBy('order_number')
            ->get();
        $validTypes = ['invoices', 'packing_slips', 'credit_memos', 'all', 'shipping_labels'];
        if (! in_array($type, $validTypes)) {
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
            'Content-Disposition' => 'attachment; filename="orders-'.date('Y-m-d-His').'.csv"',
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
