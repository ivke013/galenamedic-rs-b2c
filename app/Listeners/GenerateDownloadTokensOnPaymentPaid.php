<?php

namespace App\Listeners;

use App\Events\Payments\PaymentPaid;
use App\Models\OrderDownload;
use Illuminate\Support\Str;
use Modules\Catalog\App\Models\Product;
use Modules\Orders\App\Models\Order;

class GenerateDownloadTokensOnPaymentPaid
{
    public function handle(PaymentPaid $event): void
    {
        $order = Order::with(['items', 'latestPayment'])->find($event->orderId);
        if (!$order) {
            return;
        }
        $payment = $order->latestPayment;
        if (!$payment || $payment->status !== 'paid') {
            return;
        }

        $customer = $order->customer ?? [];
        $userId = isset($customer['id']) ? (int) $customer['id'] : null;

        $existingCount = OrderDownload::where('order_id', $order->id)->count();
        if ($existingCount > 0) {
            return;
        }

        foreach ($order->items as $orderItem) {
            $product = Product::with('downloadableLinks')->find($orderItem->product_id);
            if (!$product || $product->type !== Product::TYPE_DOWNLOADABLE) {
                continue;
            }
            $links = $product->downloadableLinks()->orderBy('position')->get();
            if ($links->isEmpty()) {
                continue;
            }

            $maxDownloads = $product->download_limit !== null ? (int) $product->download_limit : null;
            $expiresAt = null;
            if ($product->download_expires_in_days !== null && $product->download_expires_in_days > 0) {
                $expiresAt = now()->addDays((int) $product->download_expires_in_days);
            }

            foreach ($links as $link) {
                OrderDownload::create([
                    'order_id' => $order->id,
                    'order_item_id' => $orderItem->id,
                    'product_downloadable_link_id' => $link->id,
                    'user_id' => $userId,
                    'token' => Str::random(64),
                    'expires_at' => $expiresAt,
                    'download_count' => 0,
                    'max_downloads' => $maxDownloads,
                ]);
            }
        }
    }
}
