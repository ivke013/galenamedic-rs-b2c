<?php

namespace Modules\Orders\App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Orders\App\Models\Invoice;
use Modules\Orders\App\Models\InvoiceItem;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\OrderItem;

class InvoiceService
{
    /**
     * Create invoice for order with given items. Items format: [order_item_id => qty].
     * Validates: qty_invoiced + qty <= qty_ordered for each item.
     *
     * @param array<int, int> $items [order_item_id => qty]
     * @throws \InvalidArgumentException when qty would exceed ordered
     */
    public function createInvoice(Order $order, array $items): Invoice
    {
        $order->load('items');
        $orderItemIds = $order->items->pluck('id')->keyBy('id');

        foreach ($items as $orderItemId => $qty) {
            if ($qty <= 0) {
                continue;
            }
            $item = $order->items->firstWhere('id', $orderItemId);
            if (!$item) {
                throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
            }
            $qtyOrdered = $item->qty_ordered > 0 ? $item->qty_ordered : $item->quantity;
            $maxAllowed = $qtyOrdered - $item->qty_invoiced;
            if ($qty > $maxAllowed) {
                throw new \InvalidArgumentException(
                    "Cannot invoice {$qty} for item {$orderItemId}: max allowed is {$maxAllowed} (ordered: {$qtyOrdered}, already invoiced: {$item->qty_invoiced})."
                );
            }
        }

        return DB::transaction(function () use ($order, $items) {
            $number = $this->generateInvoiceNumber($order);
            $invoice = Invoice::create([
                'order_id' => $order->id,
                'number' => $number,
                'status' => Invoice::STATUS_ISSUED,
                'issued_at' => now(),
                'subtotal' => 0,
                'total_vat' => 0,
                'total' => 0,
            ]);

            $subtotal = 0;
            $totalVat = 0;
            foreach ($items as $orderItemId => $qty) {
                if ($qty <= 0) {
                    continue;
                }
                $orderItem = OrderItem::findOrFail($orderItemId);
                if ($orderItem->order_id !== $order->id) {
                    throw new \InvalidArgumentException("Order item {$orderItemId} does not belong to this order.");
                }
                $price = $orderItem->price;
                $lineTotal = $price * $qty;
                $vatAmount = (int) round($orderItem->vat_rate ? ($lineTotal * $orderItem->vat_rate / 100) : 0);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'order_item_id' => $orderItem->id,
                    'qty' => $qty,
                    'price' => $price,
                    'vat_amount' => $vatAmount,
                    'total' => $lineTotal,
                ]);

                $orderItem->increment('qty_invoiced', $qty);
                $subtotal += $lineTotal;
                $totalVat += $vatAmount;
            }

            $invoice->update([
                'subtotal' => $subtotal,
                'total_vat' => $totalVat,
                'total' => $subtotal,
            ]);

            $this->generateAndSavePdf($invoice->fresh(['items.orderItem', 'order']));
            return $invoice->fresh(['items']);
        });
    }

    /**
     * Generate invoice PDF and save to storage. Updates invoice.pdf_path.
     */
    public function generateAndSavePdf(Invoice $invoice): ?string
    {
        try {
            $invoice->load(['items.orderItem', 'order']);
            $html = view('orders::invoice-pdf', ['invoice' => $invoice])->render();
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html);
            $dir = 'invoices/' . date('Y/m');
            $filename = 'invoice-' . $invoice->number . '.pdf';
            $path = $dir . '/' . $filename;
            Storage::disk('local')->put($path, $pdf->output());
            $invoice->update(['pdf_path' => $path]);
            return $path;
        } catch (\Throwable $e) {
            report($e);
            return null;
        }
    }

    protected function generateInvoiceNumber(Order $order): string
    {
        $storeId = $order->store_id ?? 0;
        $year = date('Y');
        $last = Invoice::query()
            ->whereHas('order', fn ($q) => $q->where('store_id', $order->store_id))
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->value('number');
        $seq = 1;
        if ($last && preg_match('/INV-\d+-' . $year . '-(\d+)/', $last, $m)) {
            $seq = (int) $m[1] + 1;
        }
        return 'INV-' . $storeId . '-' . $year . '-' . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }
}
