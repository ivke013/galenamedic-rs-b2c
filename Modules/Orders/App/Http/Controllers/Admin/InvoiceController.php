<?php

namespace Modules\Orders\App\Http\Controllers\Admin;

use App\Events\Orders\InvoiceSent;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Orders\App\Models\Invoice;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Services\InvoiceService;
use Modules\Store\App\Models\Store;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService
    ) {}

    /**
     * List all invoices.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::query()->with(['order.linkedCustomer']);

        if ($request->filled('order_id')) {
            $query->where('order_id', $request->order_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('date_from')) {
            $query->whereDate('issued_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('issued_at', '<=', $request->date_to);
        }

        $perPage = max(5, min(100, (int) ($request->per_page ?? 15)));
        $invoices = $query->orderByDesc('issued_at')->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('orders::admin.invoices.index', [
            'invoices' => $invoices,
            'stores' => $stores,
            'filters' => $request->only(['order_id', 'status', 'date_from', 'date_to', 'per_page']),
        ]);
    }

    /**
     * Create invoice for an order (form submission from order show page).
     */
    public function store(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('create', Invoice::class);
        $this->authorize('update', $order);

        $request->validate([
            'items' => 'required|array',
            'items.*' => 'integer|min:0',
        ]);

        $items = array_filter($request->input('items', []), fn ($qty) => $qty > 0);
        if (empty($items)) {
            return redirect()->back()->with('error', __('orders::orders.select_at_least_one_item'));
        }

        try {
            $invoice = $this->invoiceService->createInvoice($order, $items);
            event(new InvoiceSent($invoice->id));
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        $tab = $request->input('tab', 'invoices');
        return redirect()->to(route('orders.admin.show', $order) . '#' . $tab)->with('success', __('orders::orders.invoice_created'));
    }

    /**
     * Download invoice PDF (placeholder: generate or return file path).
     */
    public function download(Invoice $invoice): StreamedResponse|RedirectResponse
    {
        $this->authorize('view', $invoice);

        if ($invoice->pdf_path && Storage::disk('local')->exists($invoice->pdf_path)) {
            return Storage::disk('local')->download(
                $invoice->pdf_path,
                'invoice-' . $invoice->number . '.pdf',
                ['Content-Type' => 'application/pdf']
            );
        }

        return redirect()->back()->with('info', __('orders::orders.pdf_not_generated'));
    }

    /**
     * Send invoice to customer (trigger email – hook for job/event).
     */
    public function send(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('view', $invoice);
        $this->authorize('update', $invoice->order);

        event(new InvoiceSent($invoice->id));
        $tab = $request->input('tab', 'invoices');
        return redirect()->to(route('orders.admin.show', $invoice->order) . '#' . $tab)->with('success', __('orders::orders.invoice_send_queued'));
    }
}
