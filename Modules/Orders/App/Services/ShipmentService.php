<?php

namespace Modules\Orders\App\Services;

use App\Events\Orders\ShipmentCreated;
use App\Events\Orders\ShipmentShipped;
use App\Events\Orders\ShipmentTrackingUpdated;
use Illuminate\Support\Facades\DB;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Models\OrderStatusHistory;
use Modules\Orders\App\Models\Shipment;
use Modules\Orders\App\Models\ShipmentEvent;
use Modules\Orders\App\Models\ShipmentItem;

class ShipmentService
{
    /**
     * Create shipment for order with given items. Items format: [order_item_id => qty].
     * Validates: qty_shipped + qty <= qty_ordered for each item.
     *
     * @param array<int, int> $items [order_item_id => qty]
     * @param array{carrier?: string, service?: string, tracking_number?: string} $data
     * @throws \InvalidArgumentException when qty would exceed ordered
     */
    public function createShipment(Order $order, array $items, array $data = []): Shipment
    {
        $order->load('items');

        foreach ($items as $orderItemId => $qty) {
            if ($qty <= 0) {
                continue;
            }
            $item = $order->items->firstWhere('id', $orderItemId);
            if (!$item) {
                throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
            }
            $qtyOrdered = $item->qty_ordered > 0 ? $item->qty_ordered : $item->quantity;
            $maxAllowed = $qtyOrdered - $item->qty_shipped;
            if ($qty > $maxAllowed) {
                throw new \InvalidArgumentException(
                    "Cannot ship {$qty} for item {$orderItemId}: max allowed is {$maxAllowed} (ordered: {$qtyOrdered}, already shipped: {$item->qty_shipped})."
                );
            }
        }

        return DB::transaction(function () use ($order, $items, $data) {
            $number = $this->generateShipmentNumber($order);
            $shipment = Shipment::create([
                'order_id' => $order->id,
                'number' => $number,
                'status' => Shipment::STATUS_PENDING,
                'carrier' => $data['carrier'] ?? null,
                'service' => $data['service'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'shipped_at' => null,
                'delivered_at' => null,
            ]);

            foreach ($items as $orderItemId => $qty) {
                if ($qty <= 0) {
                    continue;
                }
                $orderItem = OrderItem::findOrFail($orderItemId);
                if ($orderItem->order_id !== $order->id) {
                    throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
                }
                ShipmentItem::create([
                    'shipment_id' => $shipment->id,
                    'order_item_id' => $orderItem->id,
                    'qty' => $qty,
                ]);
                $orderItem->increment('qty_shipped', $qty);
            }

            $this->recordEvent($shipment, 'created', 'Shipment created');
            event(new ShipmentCreated($shipment->id));
            return $shipment->fresh(['items', 'events']);
        });
    }

    public function updateTracking(Shipment $shipment, string $trackingNumber): Shipment
    {
        $shipment->update(['tracking_number' => $trackingNumber]);
        $this->recordEvent($shipment, 'tracking_updated', "Tracking number set: {$trackingNumber}");
        event(new ShipmentTrackingUpdated($shipment->id));
        return $shipment->fresh();
    }

    /**
     * Record a shipment event (timeline entry).
     */
    public function recordEvent(Shipment $shipment, string $status, ?string $message = null, ?array $meta = null): ShipmentEvent
    {
        return ShipmentEvent::create([
            'shipment_id' => $shipment->id,
            'status' => $status,
            'message' => $message,
            'occurred_at' => now(),
            'meta' => $meta,
        ]);
    }

    /**
     * Update shipment status (e.g. shipped, in_transit, delivered).
     */
    public function updateStatus(Shipment $shipment, string $status, ?string $message = null): Shipment
    {
        $oldStatus = $shipment->status;
        $update = ['status' => $status];
        $wasShippedAtSet = false;
        if ($status === Shipment::STATUS_SHIPPED && !$shipment->shipped_at) {
            $update['shipped_at'] = now();
            $wasShippedAtSet = true;
        }
        if ($status === Shipment::STATUS_DELIVERED && !$shipment->delivered_at) {
            $update['delivered_at'] = now();
        }
        $shipment->update($update);
        $this->recordEvent($shipment, $status, $message ?: "Status changed to {$status}");
        if ($status === Shipment::STATUS_SHIPPED && $wasShippedAtSet) {
            event(new ShipmentShipped($shipment->id));
        }
        return $shipment->fresh();
    }

    protected function generateShipmentNumber(Order $order): string
    {
        $storeId = $order->store_id ?? 0;
        $year = date('Y');
        $last = Shipment::query()
            ->whereHas('order', fn ($q) => $q->where('store_id', $order->store_id))
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->value('number');
        $seq = 1;
        if ($last && preg_match('/SHP-\d+-' . $year . '-(\d+)/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }
        return 'SHP-' . $storeId . '-' . $year . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
