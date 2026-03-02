<?php

namespace Modules\Orders\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\Shipment;
use Modules\Orders\App\Services\ShipmentService;
use Modules\Store\App\Models\Store;

class ShipmentController extends Controller
{
    public function __construct(
        protected ShipmentService $shipmentService
    ) {}

    /**
     * List all shipments.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Shipment::class);

        $query = Shipment::query()->with(['order.linkedCustomer']);

        if ($request->filled('order_id')) {
            $query->where('order_id', $request->order_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('tracking_number')) {
            $query->where('tracking_number', 'like', '%' . $request->tracking_number . '%');
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $perPage = max(5, min(100, (int) ($request->per_page ?? 15)));
        $shipments = $query->orderByDesc('created_at')->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('orders::admin.shipments.index', [
            'shipments' => $shipments,
            'stores' => $stores,
            'filters' => $request->only(['order_id', 'status', 'tracking_number', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    /**
     * Create shipment for an order.
     */
    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('create', Shipment::class);
        $this->authorize('update', $order);

        $request->validate([
            'items' => 'required|array',
            'items.*' => 'integer|min:0',
            'carrier' => 'nullable|string|max:100',
            'service' => 'nullable|string|max:100',
            'tracking_number' => 'nullable|string|max:200',
        ]);

        $items = array_filter($request->input('items', []), fn ($qty) => $qty > 0);
        if (empty($items)) {
            return redirect()->back()->with('error', __('orders::orders.select_at_least_one_item'));
        }

        try {
            $this->shipmentService->createShipment($order, $items, [
                'carrier' => $request->carrier,
                'service' => $request->service,
                'tracking_number' => $request->tracking_number,
            ]);
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $tab = $request->input('tab', 'shipments');
        return redirect()->to(route('orders.admin.show', $order) . '#' . $tab)->with('success', __('orders::orders.shipment_created'));
    }

    /**
     * Update tracking number.
     */
    public function updateTracking(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);
        $request->validate(['tracking_number' => 'required|string|max:200']);
        $this->shipmentService->updateTracking($shipment, $request->tracking_number);
        $tab = $request->input('tab', 'shipments');
        return redirect()->to(route('orders.admin.show', $shipment->order) . '#' . $tab)->with('success', __('orders::orders.tracking_updated'));
    }

    /**
     * Update shipment status.
     */
    public function updateStatus(Request $request, Shipment $shipment): RedirectResponse
    {
        $this->authorize('update', $shipment);
        $request->validate([
            'status' => 'required|string|in:pending,shipped,in_transit,delivered,cancelled',
            'message' => 'nullable|string|max:500',
        ]);
        $this->shipmentService->updateStatus($shipment, $request->status, $request->message);
        $tab = $request->input('tab', 'shipments');
        return redirect()->to(route('orders.admin.show', $shipment->order) . '#' . $tab)->with('success', __('orders::orders.shipment_status_updated'));
    }
}
