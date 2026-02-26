<?php

namespace Modules\Reviews\App\Listeners;

use App\Events\Orders\OrderStatusChanged;
use Illuminate\Support\Str;
use Modules\Orders\App\Models\Order;
use Modules\Reviews\App\Models\ReviewInvitation;
use Modules\Store\App\Models\Store;

class CreateReviewInvitationsOnOrderDelivered
{
    public function handle(OrderStatusChanged $event): void
    {
        if ($event->newStatus !== Order::STATUS_DELIVERED) {
            return;
        }

        $order = Order::with('items')->find($event->orderId);
        if (!$order || !$order->items->count()) {
            return;
        }

        $customer = $order->customer;
        if (!is_array($customer)) {
            return;
        }

        $email = $customer['email'] ?? null;
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $storeId = $this->resolveStoreId($order);
        if (!$storeId) {
            return;
        }

        $deliverableAt = $order->delivered_at ?? now();
        $expiresAt = $deliverableAt->copy()->addDays(config('reviews.invitation_token_ttl_days', 30));

        foreach ($order->items as $item) {
            ReviewInvitation::firstOrCreate(
                [
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                ],
                [
                    'store_id' => $storeId,
                    'email' => $email,
                    'token_hash' => hash('sha256', Str::random(48)),
                    'deliverable_at' => $deliverableAt,
                    'expires_at' => $expiresAt,
                ]
            );
        }
    }

    protected function resolveStoreId(Order $order): ?int
    {
        if ($order->store_id) {
            return (int) $order->store_id;
        }

        $store = Store::query()->where('is_active', true)->orderBy('id')->first();

        return $store ? (int) $store->id : null;
    }
}
