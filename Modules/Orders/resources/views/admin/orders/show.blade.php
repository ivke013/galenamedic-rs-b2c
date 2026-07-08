@extends('layouts.app')

@section('page-title', $order->order_number)

@section('toolbar')
@include('partials.toolbar', [
    'title' => $order->order_number,
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.orders'), 'url' => route('orders.admin.index')],
        ['label' => $order->order_number, 'url' => null],
    ],
])
@endsection

@php
function formatMoneyBank($minor) {
    $n = (int) $minor / 100;
    $intPart = (int) floor($n);
    $decPart = (int) round(($n - $intPart) * 100);
    $decStr = str_pad($decPart, 2, '0', STR_PAD_LEFT);
    $intStr = number_format($intPart, 0, '', '.');
    return $intStr . ',' . $decStr;
}
$billingAddr = $order->orderAddresses->firstWhere('type', 'billing')?->address ?? $order->billing_address ?? [];
$shippingAddr = $order->orderAddresses->firstWhere('type', 'shipping')?->address ?? $order->shipping_address ?? [];
$customerName = null;
$customerEmail = null;
$customerPhone = null;
$customerAddr = null;
if ($order->linkedCustomer) {
    $customerName = $order->linkedCustomer->getFullName();
    $customerEmail = $order->linkedCustomer->email;
    $customerPhone = $order->linkedCustomer->phone ?? null;
    $b = $order->linkedCustomer->billing_address ?? [];
    $customerAddr = is_array($b) ? trim(($b['street'] ?? '') . ', ' . ($b['city'] ?? '') . ' ' . ($b['zip'] ?? '')) : '';
} elseif (is_array($order->customer)) {
    $customerName = $order->customer['name'] ?? null;
    $customerEmail = $order->customer['email'] ?? null;
    $customerPhone = $order->customer['phone'] ?? null;
    $customerAddr = trim(($billingAddr['street'] ?? '') . ', ' . ($billingAddr['city'] ?? '') . ' ' . ($billingAddr['zip'] ?? ''));
}
@endphp

@push('styles')
<style>
.order-show-section { border: 1px solid #e3e3e3; border-radius: 0.35rem; margin-bottom: 1rem; }
.order-show-section .card-header { background: #f5f5f5; padding: 0.75rem 1.25rem; font-weight: 600; color: #303030; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; }
.order-show-section .card-header .bi { font-size: 1.2rem; margin-right: 0.5rem; }
.order-show-section .card-body { padding: 1.25rem; background: #fff; }
.order-show-sidebar { border: 1px solid #e3e3e3; border-radius: 0.35rem; background: #fff; }
.order-show-sidebar .totals-box { border: 1px solid #e3e3e3; border-radius: 0.25rem; margin-bottom: 1rem; }
.order-show-sidebar .totals-box .card-header { background: #f8f9fa; font-weight: 600; padding: 0.5rem 1rem; border-bottom: 1px solid #e3e3e3; }
.order-show-sidebar .totals-box .card-body { padding: 1rem; }
#order-show-items-table .order-item-thumb { width: 56px; height: 56px; object-fit: cover; border-radius: 0.35rem; }
#order-show-items-table .order-item-thumb-placeholder { width: 56px; height: 56px; background: #f0f0f0; border-radius: 0.35rem; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.65rem; }
#order-show-items-table .order-item-product .product-name { font-weight: 600; color: #333; }
#order-show-items-table .order-item-product .product-sku { font-size: 0.8rem; color: #6c757d; }
#order-show-items-table tbody tr:hover { background-color: #fafafa; }
/* Actions column */
.order-show-actions-cell { text-align: right !important; }
.order-show-actions-cell .d-flex { justify-content: flex-end; gap: 0.35rem; flex-wrap: wrap; }
/* Action bar - Magento-style, square buttons, same size (matches admin-crud / products) */
.order-show-actions { background: #f8f9fa; border: 1px solid #e3e3e3; border-radius: 0.35rem; padding: 0.75rem 1.25rem; margin-bottom: 1rem; display: flex; justify-content: flex-end; flex-wrap: wrap; align-items: center; gap: 0.5rem; }
.order-show-actions .action-default,
.order-show-actions .action-default.primary,
.order-show-actions .action-shipment,
.order-show-actions .action-credit,
.order-show-actions button[type="submit"] {
    border-radius: 0 !important;
    padding: .6rem 1em !important;
    font-size: 1.1rem !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 0.4rem !important;
    text-decoration: none !important;
    cursor: pointer;
    border: 1px solid;
}
.order-show-actions .action-default {
    background: #fff !important;
    border-color: #adadad !important;
    color: #514943 !important;
}
.order-show-actions .action-default:hover {
    background: #f5f5f5 !important;
    border-color: #878787 !important;
}
.order-show-actions .action-default.primary {
    background: #eb5202 !important;
    border-color: #eb5202 !important;
    color: #fff !important;
}
.order-show-actions .action-default.primary:hover {
    background: #d04a02 !important;
    border-color: #d04a02 !important;
    color: #fff !important;
}
.order-show-actions .action-default i,
.order-show-actions .action-default.primary i,
.order-show-actions .action-shipment i,
.order-show-actions .action-credit i,
.order-show-actions button[type="submit"] i {
    color: inherit !important;
    opacity: 1;
}
.order-show-actions .action-default {
    background: #514943 !important;
    border-color: #514943 !important;
    color: #fff !important;
}
.order-show-actions .action-shipment:hover {
    background: #3d3d3d !important;
    border-color: #3d3d3d !important;
    color: #fff !important;
}
.order-show-actions .action-credit {
    background: #f59e0b !important;
    border-color: #f59e0b !important;
    color: #1f2937 !important;
}
.order-show-actions .action-credit:hover {
    background: #d97706 !important;
    border-color: #d97706 !important;
    color: #fff !important;
}
/* Tabs redesign */
.order-show-tabs { background: #fff; border: 1px solid #e3e3e3; border-radius: 0.35rem 0.35rem 0 0; padding: 0.5rem 1rem 0; gap: 0.25rem; }
.order-show-tabs .nav-link { border: none; border-radius: 0.35rem 0.35rem 0 0; padding: 0.6rem 1rem; color: #495057; font-weight: 700; }
.order-show-tabs .nav-link:hover { background: #f0f0f0; color: #212529; }
.order-show-tabs .nav-link.active { background: #eb5202; color: #fff; border-radius: 0.35rem 0.35rem 0 0; border-bottom: 1px solid #eb5202; margin-bottom: -1px; }
.order-show-tabs .nav-link .bi { margin-right: 0.4rem; opacity: 0.9; }
.order-show-tab-content { border: 1px solid #e3e3e3; border-top: none; border-radius: 0; padding: 1.25rem; background: #fff; }
</style>
@endpush

@section('content')
@if($order->isFullyRefunded())
<div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
    <i class="bi bi-exclamation-triangle-fill me-3" style="font-size: 1.5rem;"></i>
    <div>
        <strong>{{ __('orders::orders.order_refunded_notice') }}</strong>
    </div>
</div>
@elseif($order->isRefunded())
<div class="alert alert-info d-flex align-items-center mb-4" role="alert">
    <i class="bi bi-info-circle-fill me-3" style="font-size: 1.5rem;"></i>
    <div>
        <strong>{{ __('orders::orders.order_partially_refunded_notice') }}</strong>
    </div>
</div>
@endif

<div class="order-show-actions">
    <a href="{{ route('orders.admin.index') }}" class="action-default me-auto">
        <i class="bi bi-arrow-left"></i> {{ __('orders::orders.cancel') }}
    </a>
    <form method="POST" action="{{ route('orders.admin.bulk-print', 'all') }}" target="_blank" class="d-inline">
        @csrf
        <input type="hidden" name="ids[]" value="{{ $order->id }}">
        <button type="submit" class="action-default"><i class="bi bi-printer"></i> {{ __('orders::orders.print_all') }}</button>
    </form>
    @can('create', \Modules\Orders\App\Models\Invoice::class)
    <a href="{{ route('orders.admin.show', $order) }}#invoices" class="action-default primary"><i class="bi bi-file-earmark-text"></i> {{ __('orders::orders.create_invoice') }}</a>
    @endcan
    @can('create', \Modules\Orders\App\Models\Shipment::class)
    <a href="{{ route('orders.admin.show', $order) }}#shipments" class="action-default action-shipment"><i class="bi bi-truck"></i> {{ __('orders::orders.create_shipment') }}</a>
    @endcan
    @php
        $orderHasIssuedInvoice = $order->invoices->where('status', \Modules\Orders\App\Models\Invoice::STATUS_ISSUED)->isNotEmpty();
        $hasRefundableItems = $order->items->contains(fn($i) => (($i->qty_invoiced ?? 0) - ($i->qty_credited ?? 0)) > 0);
    @endphp
    @can('create', \Modules\Orders\App\Models\CreditMemo::class)
    @if($orderHasIssuedInvoice && $hasRefundableItems)
    <a href="{{ route('orders.admin.credit-memos.create', ['order_id' => $order->id]) }}" class="action-default action-credit"><i class="bi bi-file-earmark-minus"></i> {{ __('orders::orders.create_credit_memo') }}</a>
    @endif
    @endcan
</div>

<ul class="nav nav-tabs order-show-tabs mb-0" role="tablist" id="order-show-tablist">
    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#overview" data-tab="overview"><i class="bi bi-grid"></i> {{ __('orders::orders.overview') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#payment" data-tab="payment"><i class="bi bi-credit-card"></i> {{ __('orders::orders.payment') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#invoices" data-tab="invoices"><i class="bi bi-file-earmark-text"></i> {{ __('orders::orders.invoices') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#shipments" data-tab="shipments"><i class="bi bi-truck"></i> {{ __('orders::orders.shipments') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#credit_memos" data-tab="credit_memos"><i class="bi bi-file-earmark-minus"></i> {{ __('orders::orders.credit_memos') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#rma" data-tab="rma"><i class="bi bi-arrow-return-left"></i> {{ __('rma::rma.rma') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#history" data-tab="history"><i class="bi bi-clock-history"></i> {{ __('orders::orders.history_notes') }}</a></li>
</ul>

<div class="order-show-tab-content">
<div class="row">
    <div class="col-lg-9">
        <div class="tab-content">
            <div id="overview" class="tab-pane fade show active">
                {{-- Customer & Order Info (Invoice header) --}}
                <div class="card order-show-section mb-4">
                    <div class="card-header">
                        <i class="bi bi-person"></i>
                        {{ __('orders::orders.overview') }}
                    </div>
                    <div class="card-body">
                        <div class="row g-4">
                            <div class="col-md-6">
                                <div class="mb-2">
                                    <span class="text-muted small">{{ __('admin.customers') }}</span>
                                    <div class="fw-semibold">
                                        @if($order->linkedCustomer)
                                            <a href="{{ route('customers.admin.show', $order->linkedCustomer) }}">{{ $customerEmail }}</a>
                                        @else
                                            {{ $customerEmail ?? '—' }}
                                        @endif
                                    </div>
                                    @if($customerName)<div class="small">{{ $customerName }}</div>@endif
                                    @if($customerPhone)<div class="small text-muted">{{ $customerPhone }}</div>@endif
                                    @if($customerAddr)<div class="small text-muted mt-1">{{ $customerAddr }}</div>@endif
                                </div>
                                @if($order->store)
                                <div class="small text-muted">{{ __('reviews::reviews.store') }}: {{ $order->store->name }}</div>
                                @endif
                            </div>
                            <div class="col-md-6">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    @php
                                        $statusBadge = match($order->status ?? 'pending') {
                                            'cancelled' => 'bg-danger',
                                            'delivered' => 'bg-success',
                                            'returned' => 'bg-warning text-dark',
                                            default => 'bg-primary',
                                        };
                                    @endphp
                                    <span class="badge {{ $statusBadge }}">{{ ucfirst($order->status ?? 'pending') }}</span>
                                    @php $payStatus = $order->payment_status ?? '-'; $payBadgeClass = $payStatus === 'refunded' ? 'bg-warning text-dark' : ($payStatus === 'paid' ? 'bg-success' : 'bg-secondary'); @endphp
                                    <span class="badge {{ $payBadgeClass }}">{{ ucfirst($payStatus) }}</span>
                                    <span class="badge bg-info">{{ ucfirst($order->shipment_status ?? '-') }}</span>
                                </div>
                                <div class="small">
                                    <div><strong>{{ __('orders::orders.placed_at') }}:</strong> {{ $order->placed_at?->format('d.m.Y H:i') ?? '—' }}</div>
                                    @can('update', $order)
                                    <form method="POST" action="{{ route('orders.admin.update-status', $order) }}" class="mt-2 d-flex flex-wrap gap-2 align-items-center">
                                        @csrf
                                        <input type="hidden" name="tab" value="overview">
                                        <select name="status" class="form-select form-select-sm" style="width:auto">
                                            @foreach(['pending','processing','shipped','delivered','returned','cancelled'] as $s)
                                                <option value="{{ $s }}" {{ $order->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="note" placeholder="{{ __('orders::orders.add_note') }}" class="form-control form-control-sm" style="width:180px">
                                        <button type="submit" class="btn btn-sm btn-primary">{{ __('orders::orders.update') }}</button>
                                    </form>
                                    @endcan
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Products Table (Invoice items) --}}
                <div class="card order-show-section">
                    <div class="card-header">
                        <i class="bi bi-cart3"></i>
                        {{ __('orders::orders.items') }}
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle mb-0" id="order-show-items-table">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width:50px" class="text-center">#</th>
                                        <th style="width:70px" class="text-center">{{ __('catalog::catalog.thumbnail', [], 'Image') }}</th>
                                        <th class="text-start">{{ __('orders::orders.product') }}</th>
                                        <th class="text-end" style="width:100px">{{ __('orders::orders.price') }}</th>
                                        <th class="text-center" style="width:80px">{{ __('orders::orders.qty') }}</th>
                                        <th class="text-center" style="width:70px">{{ __('orders::orders.qty_invoiced') }}</th>
                                        <th class="text-center" style="width:70px">{{ __('orders::orders.qty_shipped') }}</th>
                                        <th class="text-center" style="width:70px">{{ __('orders::orders.qty_credited') }}</th>
                                        <th class="text-center" style="width:70px">{{ __('orders::orders.qty_refunded') }}</th>
                                        <th class="text-center" style="width:90px">{{ __('orders::orders.max_refundable') }}</th>
                                        <th class="text-end" style="width:110px">{{ __('orders::orders.subtotal') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($order->items as $idx => $item)
                                    @php
                                        $qty = $item->qty_ordered ?: $item->quantity;
                                        $imgUrl = $item->product?->getImageUrl();
                                        $qtyInvoiced = $item->qty_invoiced ?? 0;
                                        $qtyShipped = $item->qty_shipped ?? 0;
                                        $qtyCredited = $item->qty_credited ?? 0;
                                        $qtyRefunded = $item->qty_refunded ?? 0;
                                        $maxRefundable = max(0, $qtyInvoiced - $qtyCredited);
                                    @endphp
                                    <tr>
                                        <td class="text-center text-muted fw-medium">{{ $idx + 1 }}</td>
                                        <td class="text-center py-2">
                                            @if($imgUrl)
                                                <img src="{{ $imgUrl }}" alt="" class="order-item-thumb">
                                            @else
                                                <div class="order-item-thumb-placeholder">{{ __('catalog::catalog.no_image', [], 'No image') }}</div>
                                            @endif
                                        </td>
                                        <td class="order-item-product">
                                            <div class="product-name">{{ $item->product_name }}</div>
                                            <div class="product-sku">{{ $item->product_sku }}</div>
                                        </td>
                                        <td class="text-end">{{ formatMoneyBank($item->price) }}</td>
                                        <td class="text-center">{{ $qty }}</td>
                                        <td class="text-center">{{ $qtyInvoiced }}</td>
                                        <td class="text-center">{{ $qtyShipped }}</td>
                                        <td class="text-center">{{ $qtyCredited }}</td>
                                        <td class="text-center">{{ $qtyRefunded }}</td>
                                        <td class="text-center">{{ $maxRefundable }}</td>
                                        <td class="text-end fw-semibold">{{ formatMoneyBank($item->total) }}</td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="11" class="text-center text-muted py-5">{{ __('orders::orders.no_items') }}</td>
                                    </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div id="payment" class="tab-pane fade">
                <div class="card order-show-section">
                    <div class="card-header"><i class="bi bi-credit-card"></i> {{ __('orders::orders.payment') }}</div>
                    <div class="card-body">
                        @if($order->payments->count())
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr><th>Gateway</th><th>Status</th><th>Amount</th><th>Transaction ID</th><th>Paid at</th>@can('update', $order)<th class="order-show-actions-cell">{{ __('orders::orders.actions') }}</th>@endcan</tr>
                                </thead>
                                <tbody>
                                    @foreach($order->payments as $p)
                                    <tr>
                                        <td>{{ $p->gateway ?? '—' }}</td>
                                        <td>{{ $p->status }}</td>
                                        <td>{{ formatMoneyBank($p->amount) }} {{ $p->currency ?? 'RSD' }}</td>
                                        <td>{{ $p->transaction_id ?? '—' }}</td>
                                        <td>{{ $p->paid_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                        @can('update', $order)
                                        <td class="order-show-actions-cell">
                                            <div class="d-flex">
                                            @if($p->status === 'paid')
                                            <form method="POST" action="{{ route('orders.admin.refund-payment', [$order, $p]) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.refund_payment_confirm') }}');">
                                                @csrf
                                                <input type="hidden" name="tab" value="payment">
                                                <button type="submit" class="btn btn-sm btn-danger">{{ __('orders::orders.refund_payment') }}</button>
                                            </form>
                                            @else
                                            <span class="text-muted small">{{ ucfirst($p->status) }}</span>
                                            @endif
                                            </div>
                                        </td>
                                        @endcan
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @else
                        @if(($order->payment_status ?? 'pending') === 'paid' && $order->paid_at)
                        <p class="text-muted mb-3">
                            {{ __('orders::orders.payment_status') }}: <strong>{{ ucfirst($order->payment_status) }}</strong> — {{ $order->paid_at->format('d.m.Y H:i') }}
                        </p>
                        @else
                        <p class="text-muted mb-3">{{ __('orders::orders.no_payment_records') }}</p>
                        @endif
                        @can('update', $order)
                        @if(class_exists(\Modules\Payments\App\Models\Payment::class))
                        <div class="mt-3">
                            <h6 class="mb-3">{{ __('orders::orders.record_payment') }}</h6>
                            <form method="POST" action="{{ route('orders.admin.record-payment', $order) }}" class="row g-3">
                                @csrf
                                <input type="hidden" name="tab" value="payment">
                                <div class="col-md-4">
                                    <label class="form-label">{{ __('orders::orders.payment_method') }}</label>
                                    <select name="gateway" class="form-select" required>
                                        <option value="">{{ __('orders::orders.please_select') }}</option>
                                        <option value="cash_on_delivery" {{ old('gateway', $order->payment_method ?: 'cash_on_delivery') === 'cash_on_delivery' ? 'selected' : '' }}>{{ __('orders::orders.cash_on_delivery') }}</option>
                                        <option value="cod" {{ old('gateway', $order->payment_method) === 'cod' ? 'selected' : '' }}>{{ __('orders::orders.cod') }}</option>
                                        <option value="bank_transfer" {{ old('gateway', $order->payment_method) === 'bank_transfer' ? 'selected' : '' }}>{{ __('orders::orders.bank_transfer') }}</option>
                                        <option value="card" {{ old('gateway', $order->payment_method) === 'card' ? 'selected' : '' }}>{{ __('orders::orders.card') }}</option>
                                        <option value="other" {{ old('gateway', $order->payment_method) === 'other' ? 'selected' : '' }}>{{ __('orders::orders.other') }}</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">{{ __('orders::orders.total') }}</label>
                                    <input type="number" name="amount" class="form-control" step="0.01" min="0" value="{{ number_format($order->total / 100, 2, '.', '') }}" required>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Transaction ID</label>
                                    <input type="text" name="transaction_id" class="form-control" placeholder="Optional">
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary">{{ __('orders::orders.record_payment') }}</button>
                                </div>
                            </form>
                        </div>
                        @endif
                        @endcan
                        @endif
                    </div>
                </div>
            </div>

            <div id="invoices" class="tab-pane fade">
                <div class="card order-show-section">
                    <div class="card-header"><i class="bi bi-file-earmark-text"></i> {{ __('orders::orders.invoices') }}</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr><th>Number</th><th>Status</th><th>Issued at</th><th>Total</th><th class="order-show-actions-cell">Actions</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($order->invoices as $inv)
                                    <tr>
                                        <td>{{ $inv->number }}</td>
                                        <td>{{ $inv->status }}</td>
                                        <td>{{ $inv->issued_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                        <td>{{ formatMoneyBank($inv->total) }}</td>
                                        <td class="order-show-actions-cell">
                                            <div class="d-flex">
                                            <a href="{{ route('orders.admin.invoices.download', $inv) }}" class="btn btn-sm btn-primary">{{ __('orders::orders.download_pdf') }}</a>
                                            <form method="POST" action="{{ route('orders.admin.invoices.send', $inv) }}" class="d-inline">@csrf<input type="hidden" name="tab" value="invoices"><button type="submit" class="btn btn-sm btn-info text-white">{{ __('orders::orders.send_to_customer') }}</button></form>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('orders::orders.no_invoices') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @can('update', $order)
                        @if($order->items->count())
                        <div class="mt-4">
                            <h6 class="mb-3">{{ __('orders::orders.create_invoice') }}</h6>
                            <form method="POST" action="{{ route('orders.admin.invoices.store', $order) }}">
                                @csrf
                                <input type="hidden" name="tab" value="invoices">
                                <div class="table-responsive mb-2">
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-light"><tr><th>{{ __('orders::orders.product') }}</th><th>Qty ordered</th><th>Qty invoiced</th><th>Qty to invoice</th></tr></thead>
                                        <tbody>
                                            @foreach($order->items as $item)
                                            @php $qtyOrdered = $item->qty_ordered ?: $item->quantity; $remaining = $qtyOrdered - $item->qty_invoiced; @endphp
                                            @if($remaining > 0)
                                            <tr>
                                                <td>{{ $item->product_name }}</td>
                                                <td>{{ $qtyOrdered }}</td>
                                                <td>{{ $item->qty_invoiced }}</td>
                                                <td><input type="number" name="items[{{ $item->id }}]" value="{{ $remaining }}" min="0" max="{{ $remaining }}" class="form-control form-control-sm" style="width:80px"></td>
                                            </tr>
                                            @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="submit" class="btn btn-primary">{{ __('orders::orders.create_invoice') }}</button>
                            </form>
                        </div>
                        @endif
                        @endcan
                    </div>
                </div>
            </div>

            <div id="shipments" class="tab-pane fade">
                <div class="card order-show-section">
                    <div class="card-header"><i class="bi bi-truck"></i> {{ __('orders::orders.shipments') }}</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr><th>Number</th><th>Status</th><th>Carrier</th><th>Tracking</th><th>Shipped at</th><th class="order-show-actions-cell">Actions</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($order->shipments as $ship)
                                    <tr>
                                        <td>{{ $ship->number }}</td>
                                        <td>{{ $ship->status }}</td>
                                        <td>{{ $ship->carrier ?? '—' }}</td>
                                        <td>{{ $ship->tracking_number ?? '—' }}</td>
                                        <td>{{ $ship->shipped_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                        <td class="order-show-actions-cell">
                                            <div class="d-flex">
                                            @can('update', $ship)
                                            @if($ship->status === 'pending')
                                            <form method="POST" action="{{ route('orders.admin.shipments.status', $ship) }}" class="d-inline" onsubmit="return confirm('{{ __('orders::orders.confirm_mark_shipped', [], 'Mark as shipped? This will consume inventory reservations.') }}');">
                                                @csrf
                                                <input type="hidden" name="tab" value="shipments">
                                                <input type="hidden" name="status" value="shipped">
                                                <input type="hidden" name="message" value="">
                                                <button type="submit" class="btn btn-sm btn-success">Mark as Shipped</button>
                                            </form>
                                            @endif
                                            <form method="POST" action="{{ route('orders.admin.shipments.tracking', $ship) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="tab" value="shipments">
                                                <input type="text" name="tracking_number" value="{{ $ship->tracking_number }}" placeholder="Tracking" class="form-control form-control-sm d-inline-block" style="width:120px">
                                                <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                            </form>
                                            <form method="POST" action="{{ route('orders.admin.shipments.status', $ship) }}" class="d-inline">
                                                @csrf
                                                <input type="hidden" name="tab" value="shipments">
                                                <select name="status" class="form-select form-select-sm d-inline-block" style="width:auto">
                                                    @foreach(['pending','shipped','in_transit','delivered','cancelled'] as $s)
                                                        <option value="{{ $s }}" {{ $ship->status === $s ? 'selected' : '' }}>{{ $s }}</option>
                                                    @endforeach
                                                </select>
                                                <input type="text" name="message" placeholder="Note" class="form-control form-control-sm d-inline-block" style="width:100px">
                                                <button type="submit" class="btn btn-sm btn-secondary">Update status</button>
                                            </form>
                                            @endcan
                                            </div>
                                        </td>
                                    </tr>
                                    @if($ship->events->count())
                                    <tr><td colspan="6" class="small text-muted">
                                        <strong>Timeline:</strong>
                                        @foreach($ship->events as $ev)
                                            {{ $ev->occurred_at->format('d.m.Y H:i') }} {{ $ev->status }}@if($ev->message): {{ $ev->message }}@endif;
                                        @endforeach
                                    </td></tr>
                                    @endif
                                    @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('orders::orders.no_invoices', [], 'No shipments.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @can('update', $order)
                        @if($order->items->count())
                        <div class="mt-4">
                            <h6 class="mb-3">{{ __('orders::orders.create_shipment') }}</h6>
                            <form method="POST" action="{{ route('orders.admin.shipments.store', $order) }}">
                                @csrf
                                <input type="hidden" name="tab" value="shipments">
                                <div class="row g-2 mb-2">
                                    <div class="col-md-3"><input type="text" name="carrier" class="form-control form-control-sm" placeholder="Carrier"></div>
                                    <div class="col-md-3"><input type="text" name="service" class="form-control form-control-sm" placeholder="Service"></div>
                                    <div class="col-md-3"><input type="text" name="tracking_number" class="form-control form-control-sm" placeholder="Tracking number"></div>
                                </div>
                                <div class="table-responsive mb-2">
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-light"><tr><th>{{ __('orders::orders.product') }}</th><th>Qty ordered</th><th>Qty shipped</th><th>Qty to ship</th></tr></thead>
                                        <tbody>
                                            @foreach($order->items as $item)
                                            @php $qtyOrdered = $item->qty_ordered ?: $item->quantity; $remaining = $qtyOrdered - $item->qty_shipped; @endphp
                                            @if($remaining > 0)
                                            <tr>
                                                <td>{{ $item->product_name }}</td>
                                                <td>{{ $qtyOrdered }}</td>
                                                <td>{{ $item->qty_shipped }}</td>
                                                <td><input type="number" name="items[{{ $item->id }}]" value="{{ $remaining }}" min="0" max="{{ $remaining }}" class="form-control form-control-sm" style="width:80px"></td>
                                            </tr>
                                            @endif
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                                <button type="submit" class="btn btn-primary">{{ __('orders::orders.create_shipment') }}</button>
                            </form>
                        </div>
                        @endif
                        @endcan
                    </div>
                </div>
            </div>

            <div id="credit_memos" class="tab-pane fade">
                @php
                    $orderHasIssuedInvoice = $order->invoices->where('status', \Modules\Orders\App\Models\Invoice::STATUS_ISSUED)->isNotEmpty();
                    $hasRefundable = $order->items->contains(fn($i) => (($i->qty_invoiced ?? 0) - ($i->qty_credited ?? 0)) > 0);
                @endphp
                <div class="card order-show-section">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-file-earmark-minus"></i> {{ __('orders::orders.credit_memos') }}</span>
                        @can('update', $order)
                        @if($orderHasIssuedInvoice && $hasRefundable)
                        <a href="{{ route('orders.admin.credit-memos.create', ['order_id' => $order->id]) }}" class="btn btn-sm btn-primary">{{ __('orders::orders.create_credit_memo') }}</a>
                        @endif
                        @endcan
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr><th>Number</th><th>{{ __('orders::orders.status') }}</th><th>{{ __('orders::orders.placed_at') }}</th><th>{{ __('orders::orders.total') }}</th><th class="order-show-actions-cell">Actions</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($order->creditMemos as $cm)
                                    <tr>
                                        <td>{{ $cm->number }}</td>
                                        <td>
                                            @if($cm->status === 'issued')<span class="badge bg-success">{{ __('orders::orders.issued') }}</span>
                                            @elseif($cm->status === 'voided')<span class="badge bg-secondary">{{ __('orders::orders.voided') }}</span>
                                            @else<span class="badge bg-warning text-dark">{{ __('orders::orders.draft') }}</span>@endif
                                        </td>
                                        <td>{{ $cm->created_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                        <td>{{ formatMoneyBank($cm->total ?? 0) }} {{ $cm->currency ?? $order->currency ?? 'RSD' }}</td>
                                        <td class="order-show-actions-cell">
                                            <div class="d-flex">
                                            <a href="{{ route('orders.admin.credit-memos.show', $cm) }}" class="btn btn-sm btn-primary">{{ __('orders::orders.view') }}</a>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">{{ __('orders::orders.no_credit_memos') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @can('update', $order)
                        @if($hasRefundable && $orderHasIssuedInvoice)
                        <a href="{{ route('orders.admin.credit-memos.create', ['order_id' => $order->id]) }}" class="btn btn-primary mt-2">{{ __('orders::orders.create_credit_memo') }}</a>
                        @endif
                        @endcan
                    </div>
                </div>
            </div>

            <div id="rma" class="tab-pane fade">
                <div class="card order-show-section">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <span><i class="bi bi-arrow-return-left"></i> {{ __('rma::rma.rma') }}</span>
                        @can('create', \Modules\Rma\App\Models\RmaReturn::class)
                        <a href="{{ route('rma.admin.create', ['order_id' => $order->id]) }}" class="btn btn-sm btn-primary">{{ __('rma::rma.create_rma') }}</a>
                        @endcan
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr><th>{{ __('rma::rma.rma') }}</th><th>{{ __('rma::rma.status') }}</th><th>{{ __('rma::rma.requested_at') }}</th><th class="order-show-actions-cell">{{ __('orders::orders.actions') }}</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($order->rmaReturns as $r)
                                    <tr>
                                        <td>{{ $r->number }}</td>
                                        <td>
                                            @if($r->status === 'pending')<span class="badge bg-warning text-dark">{{ __('rma::rma.pending') }}</span>
                                            @elseif($r->status === 'approved')<span class="badge bg-info">{{ __('rma::rma.approved') }}</span>
                                            @elseif($r->status === 'received')<span class="badge bg-success">{{ __('rma::rma.received') }}</span>
                                            @elseif($r->status === 'rejected')<span class="badge bg-danger">{{ __('rma::rma.rejected') }}</span>
                                            @elseif($r->status === 'closed')<span class="badge bg-secondary">{{ __('rma::rma.closed') }}</span>
                                            @else<span class="badge bg-secondary">{{ $r->status }}</span>@endif
                                        </td>
                                        <td>{{ $r->created_at?->format('d.m.Y H:i') ?? '—' }}</td>
                                        <td class="order-show-actions-cell">
                                            <a href="{{ route('rma.admin.show', $r) }}" class="btn btn-sm btn-primary">{{ __('orders::orders.view') }}</a>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="4" class="text-center text-muted py-4">{{ __('rma::rma.no_returns') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @can('create', \Modules\Rma\App\Models\RmaReturn::class)
                        <a href="{{ route('rma.admin.create', ['order_id' => $order->id]) }}" class="btn btn-primary mt-2">{{ __('rma::rma.create_rma') }}</a>
                        @endcan
                    </div>
                </div>
            </div>

            <div id="history" class="tab-pane fade">
                <div class="card order-show-section">
                    <div class="card-header"><i class="bi bi-clock-history"></i> {{ __('orders::orders.history_notes') }}</div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="table-light">
                                    <tr><th>Date</th><th>Action</th><th>From</th><th>To</th><th>Note</th><th>Actor</th></tr>
                                </thead>
                                <tbody>
                                    @forelse($order->orderStatusHistories as $h)
                                    <tr>
                                        <td>{{ $h->created_at?->format('d.m.Y H:i') }}</td>
                                        <td>{{ $h->action }}</td>
                                        <td>{{ $h->from_status ?? '—' }}</td>
                                        <td>{{ $h->to_status ?? '—' }}</td>
                                        <td>{{ $h->note ?? '—' }}</td>
                                        <td class="small">{{ $h->actor_id ? 'User#' . $h->actor_id : '—' }} {{ $h->ip ? ' / ' . $h->ip : '' }}</td>
                                    </tr>
                                    @empty
                                    <tr><td colspan="6" class="text-center text-muted py-4">{{ __('orders::orders.no_invoices', [], 'No history.') }}</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @can('addNote', $order)
                        <form method="POST" action="{{ route('orders.admin.add-note', $order) }}" class="mt-4">
                            @csrf
                            <input type="hidden" name="tab" value="history">
                            <textarea name="note" class="form-control" rows="2" placeholder="{{ __('orders::orders.add_note') }}" required></textarea>
                            <button type="submit" class="btn btn-primary mt-2">{{ __('orders::orders.add_note') }}</button>
                        </form>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-3">
        <div class="card order-show-sidebar sticky-top" style="top: 1rem;">
            <div class="card-body">
                <div class="totals-box card mb-3">
                    <div class="card-header">
                        <i class="bi bi-cash-stack"></i>
                        {{ __('orders::orders.order_total') }}
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>{{ __('orders::orders.subtotal') }}:</span>
                            <span class="fw-semibold">{{ formatMoneyBank($order->subtotal ?? 0) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>{{ __('orders::orders.shipping_cost') }}:</span>
                            <span class="fw-semibold">{{ formatMoneyBank($order->shipping_cost ?? 0) }}</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center {{ !$order->isRefunded() ? 'mb-0' : 'mb-2' }}">
                            <span class="fw-bold">{{ __('orders::orders.grand_total') }}:</span>
                            <span class="fw-bold {{ !$order->isRefunded() ? 'fs-5' : '' }}">{{ formatMoneyBank($order->total ?? 0) }} {{ $order->currency ?? 'RSD' }}</span>
                        </div>
                        @if($order->isRefunded())
                        <div class="d-flex justify-content-between mb-2 text-danger">
                            <span>{{ __('orders::orders.amount_refunded') }}:</span>
                            <span class="fw-semibold">−{{ formatMoneyBank($order->total_refunded) }}</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold">{{ __('orders::orders.net_amount') }}:</span>
                            @if($order->isFullyRefunded())
                            <span class="fw-bold fs-5 text-success">{{ __('orders::orders.fully_refunded') }}</span>
                            @else
                            <span class="fw-bold fs-5">{{ formatMoneyBank($order->net_amount) }} {{ $order->currency ?? 'RSD' }}</span>
                            @endif
                        </div>
                        @endif
                    </div>
                </div>
                <a href="{{ route('orders.admin.index') }}" class="btn btn-outline-secondary w-100">{{ __('orders::orders.cancel') }}</a>
            </div>
        </div>
    </div>
</div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    var hash = window.location.hash;
    var activeTab = (hash && hash.startsWith('#')) ? hash.slice(1) : null;
    var tabList = document.getElementById('order-show-tablist');
    if (tabList && typeof bootstrap !== 'undefined') {
        if (activeTab) {
            var tabEl = tabList.querySelector('a[href="#' + activeTab + '"]');
            if (tabEl) {
                new bootstrap.Tab(tabEl).show();
            }
        }
        tabList.querySelectorAll('a[data-bs-toggle="tab"]').forEach(function(a) {
            a.addEventListener('shown.bs.tab', function(e) {
                var tabId = e.target.getAttribute('href').slice(1);
                if (history.replaceState) {
                    history.replaceState(null, null, '#' + tabId);
                } else {
                    window.location.hash = tabId;
                }
            });
        });
    }
});
</script>
@endpush
@endsection
