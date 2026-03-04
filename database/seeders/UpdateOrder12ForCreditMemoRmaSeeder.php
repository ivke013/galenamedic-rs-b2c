<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;
use Modules\Orders\App\Models\CreditMemo;
use Modules\Orders\App\Models\CreditMemoItem;
use Modules\Orders\App\Models\OrderStatusHistory;
use Modules\Rma\App\Models\RmaReturn;
use Modules\Rma\App\Models\RmaReturnItem;

/**
 * Ažurira porudžbinu 12 da ima qty_shipped na stavkama, credit memo, RMA i history zapise
 * za testiranje novih funkcionalnosti.
 */
class UpdateOrder12ForCreditMemoRmaSeeder extends Seeder
{
    public function run(): void
    {
        $order = Order::find(12);
        if (!$order) {
            $this->command->warn('Porudžbina 12 ne postoji. Kreiraj porudžbinu pre pokretanja seedera.');
            return;
        }

        // 1. Ažuriraj order_items da imaju qty_shipped >= 1 (za Credit Memo / RMA)
        $order->load('items');
        foreach ($order->items as $item) {
            $qtyOrdered = $item->qty_ordered ?: $item->quantity ?: 1;
            if (($item->qty_shipped ?? 0) < 1) {
                $item->update([
                    'qty_ordered' => $qtyOrdered,
                    'qty_shipped' => min(1, $qtyOrdered),
                    'qty_refunded' => $item->qty_refunded ?? 0,
                ]);
            }
        }

        // 2. Kreiraj payment ako ne postoji (za Refund dugme)
        if (class_exists(\Modules\Payments\App\Models\Payment::class)) {
            $hasPaidPayment = $order->payments()->where('status', 'paid')->exists();
            if (!$hasPaidPayment) {
                \Modules\Payments\App\Models\Payment::create([
                    'order_id' => $order->id,
                    'gateway' => 'cash_on_delivery',
                    'status' => 'paid',
                    'amount' => $order->total ?? 0,
                    'currency' => $order->currency ?? 'RSD',
                    'transaction_id' => 'TXN-' . $order->id . '-' . time(),
                    'paid_at' => now(),
                ]);
            }
        }

        // 3. Kreiraj Credit Memo ako ne postoji
        $creditMemo = $order->creditMemos()->first();
        if (!$creditMemo && $order->items->count() > 0) {
            $firstItem = $order->items->first();
            $qtyShipped = $firstItem->qty_shipped ?? 1;
            $qtyRefunded = $firstItem->qty_refunded ?? 0;
            $qtyForCm = min(1, max(0, $qtyShipped - $qtyRefunded));
            if ($qtyForCm > 0) {
                $number = 'CM-' . ($order->store_id ?? 0) . '-' . date('Y') . '-00001';
                $existing = CreditMemo::where('number', $number)->exists();
                if ($existing) {
                    $lastNum = CreditMemo::whereYear('created_at', date('Y'))->orderByDesc('id')->value('number');
                    $seq = 1;
                    if ($lastNum && preg_match('/CM-\d+-' . date('Y') . '-(\d+)/', $lastNum, $m)) {
                        $seq = (int) $m[1] + 1;
                    }
                    $number = 'CM-' . ($order->store_id ?? 0) . '-' . date('Y') . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
                }
                $creditMemo = CreditMemo::create([
                    'order_id' => $order->id,
                    'number' => $number,
                    'status' => 'issued',
                    'subtotal' => $firstItem->price * $qtyForCm,
                    'total_vat' => 0,
                    'total' => $firstItem->price * $qtyForCm,
                    'issued_at' => now(),
                ]);
                CreditMemoItem::create([
                    'credit_memo_id' => $creditMemo->id,
                    'order_item_id' => $firstItem->id,
                    'qty' => $qtyForCm,
                    'price' => $firstItem->price,
                    'vat_amount' => 0,
                    'total' => $firstItem->price * $qtyForCm,
                ]);
                $firstItem->increment('qty_refunded', $qtyForCm);
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => 1,
                    'actor_type' => 'Modules\UserManager\App\Models\User',
                    'action' => 'credit_memo_issued',
                    'from_status' => null,
                    'to_status' => null,
                    'note' => "Credit Memo {$creditMemo->number} issued.",
                    'ip' => '127.0.0.1',
                    'meta' => ['credit_memo_id' => $creditMemo->id],
                ]);
            }
        }

        // 4. Kreiraj RMA ako ne postoji
        $rma = class_exists(\Modules\Rma\App\Models\RmaReturn::class)
            ? RmaReturn::where('order_id', $order->id)->first()
            : null;
        if (!class_exists(\Modules\Rma\App\Models\RmaReturn::class)) {
            $this->command->warn('RMA modul nije učitan – preskačem RMA.');
        } elseif (!$rma && $order->items->count() > 0) {
            // RMA: uzmi stavku koja još ima refundable qty (možda drugu od Credit Memo)
            $itemForRma = $order->items->first(fn ($i) => (($i->qty_shipped ?? 0) - ($i->qty_refunded ?? 0)) > 0);
            $itemForRma ??= $order->items->first();
            $qtyShipped = $itemForRma->qty_shipped ?? 1;
            $qtyRefunded = $itemForRma->qty_refunded ?? 0;
            $qtyForRma = min(1, max(0, $qtyShipped - $qtyRefunded));
            if ($qtyForRma > 0) {
                $number = 'RMA-' . ($order->store_id ?? 0) . '-' . date('Y') . '-00001';
                $existing = RmaReturn::where('number', $number)->exists();
                if ($existing) {
                    $lastNum = RmaReturn::whereYear('created_at', date('Y'))->orderByDesc('id')->value('number');
                    $seq = 1;
                    if ($lastNum && preg_match('/RMA-\d+-' . date('Y') . '-(\d+)/', $lastNum, $m)) {
                        $seq = (int) $m[1] + 1;
                    }
                    $number = 'RMA-' . ($order->store_id ?? 0) . '-' . date('Y') . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
                }
                $rma = RmaReturn::create([
                    'order_id' => $order->id,
                    'customer_id' => $order->customer_id,
                    'number' => $number,
                    'status' => 'received',
                    'reason' => 'Test RMA - reklamacija',
                    'note' => 'Kreirano seedom za test.',
                    'created_by' => 1,
                    'approved_at' => now(),
                    'received_at' => now(),
                ]);
                RmaReturnItem::create([
                    'rma_return_id' => $rma->id,
                    'order_item_id' => $itemForRma->id,
                    'qty_requested' => $qtyForRma,
                    'qty_received' => $qtyForRma,
                ]);
                $itemForRma->increment('qty_refunded', $qtyForRma);
                OrderStatusHistory::create([
                    'order_id' => $order->id,
                    'actor_id' => 1,
                    'actor_type' => 'Modules\UserManager\App\Models\User',
                    'action' => 'rma_received',
                    'from_status' => null,
                    'to_status' => null,
                    'note' => "RMA {$rma->number} marked as received.",
                    'ip' => '127.0.0.1',
                    'meta' => ['rma_return_id' => $rma->id],
                ]);
            }
        }

        $this->command->info('Porudžbina 12 ažurirana za Credit Memo i RMA.');
    }
}
