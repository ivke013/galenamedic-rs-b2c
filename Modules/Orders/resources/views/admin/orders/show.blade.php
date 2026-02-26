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

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('info'))
    <div class="alert alert-info alert-dismissible fade show" role="alert">
        {{ session('info') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#overview">{{ __('orders::orders.overview') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#items">{{ __('orders::orders.items') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#payment">{{ __('orders::orders.payment') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#invoices">{{ __('orders::orders.invoices') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#shipments">{{ __('orders::orders.shipments') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#history">{{ __('orders::orders.history_notes') }}</a></li>
</ul>

<div class="tab-content">
    <div id="overview" class="tab-pane fade show active">
        <div class="row">
            <div class="col-md-6">
                <p><strong>{{ __('orders::orders.status') }}:</strong> {{ $order->status }}</p>
                <p><strong>{{ __('orders::orders.placed_at') }}:</strong> {{ $order->placed_at?->format('Y-m-d H:i') ?? '-' }}</p>
                <p><strong>{{ __('orders::orders.payment_status') }}:</strong> {{ $order->payment_status ?? '-' }}</p>
                <p><strong>{{ __('orders::orders.shipment_status') }}:</strong> {{ $order->shipment_status ?? '-' }}</p>
                <p><strong>{{ __('orders::orders.total') }}:</strong> {{ number_format($order->total / 100, 2) }} {{ $order->currency ?? 'RSD' }}</p>
                @if($order->store)<p><strong>Store:</strong> {{ $order->store->name }}</p>@endif
                <p><strong>{{ __('admin.customers') }}:</strong>
                    @if($order->linkedCustomer)
                        <a href="{{ route('customers.admin.show', $order->linkedCustomer) }}">{{ $order->linkedCustomer->email }}</a>@if($order->linkedCustomer->getFullName()) ({{ $order->linkedCustomer->getFullName() }})@endif
                    @elseif(is_array($order->customer))
                        {{ $order->customer['email'] ?? '-' }} {{ isset($order->customer['name']) ? ' (' . $order->customer['name'] . ')' : '' }}
                    @else
                        —
                    @endif
                </p>
            </div>
        </div>
        @can('update', $order)
        <form method="POST" action="{{ route('orders.admin.update-status', $order) }}" class="mt-3 d-inline">
            @csrf
            <select name="status" class="admin__control-select d-inline-block w-auto">
                @foreach(['pending','processing','shipped','delivered','cancelled'] as $s)
                    <option value="{{ $s }}" {{ $order->status === $s ? 'selected' : '' }}>{{ $s }}</option>
                @endforeach
            </select>
            <input type="text" name="note" placeholder="Note (optional)" class="admin__control-text d-inline-block w-auto ms-1">
            <button type="submit" class="btn btn-sm btn-primary ms-1">Update status</button>
        </form>
        @endcan
    </div>

    <div id="items" class="tab-pane fade">
        <div class="admin__data-grid"><div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead><tr><th>Product</th><th>SKU</th><th>Qty</th><th>Qty invoiced</th><th>Qty shipped</th><th>Price</th><th>Total</th></tr></thead>
            <tbody>
                @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->product_sku }}</td>
                    <td>{{ $item->qty_ordered ?: $item->quantity }}</td>
                    <td>{{ $item->qty_invoiced }}</td>
                    <td>{{ $item->qty_shipped }}</td>
                    <td>{{ number_format($item->price / 100, 2) }}</td>
                    <td>{{ number_format($item->total / 100, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div></div>
    </div>

    <div id="payment" class="tab-pane fade">
        @if($order->payments->count())
            <div class="admin__data-grid"><div class="admin__data-grid-wrapper">
            <table class="admin__data-grid-table">
                <thead><tr><th>Gateway</th><th>Status</th><th>Amount</th><th>Transaction ID</th><th>Paid at</th></tr></thead>
                <tbody>
                    @foreach($order->payments as $p)
                    <tr>
                        <td>{{ $p->gateway ?? '-' }}</td>
                        <td>{{ $p->status }}</td>
                        <td>{{ number_format($p->amount / 100, 2) }} {{ $p->currency ?? 'RSD' }}</td>
                        <td>{{ $p->transaction_id ?? '-' }}</td>
                        <td>{{ $p->paid_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            </div></div>
        @else
            <p>No payment records.</p>
        @endif
    </div>

    <div id="invoices" class="tab-pane fade">
        <div class="admin__data-grid"><div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead><tr><th>Number</th><th>Status</th><th>Issued at</th><th>Total</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach($order->invoices as $inv)
                <tr>
                    <td>{{ $inv->number }}</td>
                    <td>{{ $inv->status }}</td>
                    <td>{{ $inv->issued_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    <td>{{ number_format($inv->total / 100, 2) }}</td>
                    <td>
                        <a href="{{ route('orders.admin.invoices.download', $inv) }}" class="btn btn-sm btn-light">{{ __('orders::orders.download_pdf') }}</a>
                        <form method="POST" action="{{ route('orders.admin.invoices.send', $inv) }}" class="d-inline">@csrf<button type="submit" class="btn btn-sm btn-light">{{ __('orders::orders.send_to_customer') }}</button></form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @can('update', $order)
        <div class="mt-3">
            <h6>{{ __('orders::orders.create_invoice') }}</h6>
            <form method="POST" action="{{ route('orders.admin.invoices.store', $order) }}">
                @csrf
                <div class="admin__data-grid mt-2"><div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table">
                    <thead><tr><th>Product</th><th>Qty ordered</th><th>Qty invoiced</th><th>Qty to invoice</th></tr></thead>
                    <tbody>
                        @foreach($order->items as $item)
                        @php $qtyOrdered = $item->qty_ordered ?: $item->quantity; $remaining = $qtyOrdered - $item->qty_invoiced; @endphp
                        @if($remaining > 0)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ $qtyOrdered }}</td>
                            <td>{{ $item->qty_invoiced }}</td>
                            <td><input type="number" name="items[{{ $item->id }}]" value="{{ $remaining }}" min="0" max="{{ $remaining }}" class="form-control form-control-sm w-25"></td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
                </div></div>
                <button type="submit" class="btn btn-primary mt-2">{{ __('orders::orders.create_invoice') }}</button>
            </form>
        </div>
        @endcan
    </div>

    <div id="shipments" class="tab-pane fade">
        <div class="admin__data-grid"><div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead><tr><th>Number</th><th>Status</th><th>Carrier</th><th>Tracking</th><th>Shipped at</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach($order->shipments as $ship)
                <tr>
                    <td>{{ $ship->number }}</td>
                    <td>{{ $ship->status }}</td>
                    <td>{{ $ship->carrier ?? '-' }}</td>
                    <td>{{ $ship->tracking_number ?? '-' }}</td>
                    <td>{{ $ship->shipped_at?->format('Y-m-d H:i') ?? '-' }}</td>
                    <td>
                        @can('update', $ship)
                        <form method="POST" action="{{ route('orders.admin.shipments.tracking', $ship) }}" class="d-inline">
                            @csrf
                            <input type="text" name="tracking_number" value="{{ $ship->tracking_number }}" placeholder="Tracking" class="form-control form-control-sm d-inline-block w-auto">
                            <button type="submit" class="btn btn-sm btn-light">Update</button>
                        </form>
                        <form method="POST" action="{{ route('orders.admin.shipments.status', $ship) }}" class="d-inline ms-1">
                            @csrf
                            <select name="status" class="form-select form-select-sm d-inline-block w-auto">
                                @foreach(['pending','shipped','in_transit','delivered','cancelled'] as $s)
                                    <option value="{{ $s }}" {{ $ship->status === $s ? 'selected' : '' }}>{{ $s }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="message" placeholder="Message" class="form-control form-control-sm d-inline-block w-auto">
                            <button type="submit" class="btn btn-sm btn-light">Update status</button>
                        </form>
                        @endcan
                    </td>
                </tr>
                <tr>
                    <td colspan="6">
                        <small><strong>Timeline:</strong>
                        @foreach($ship->events as $ev)
                            {{ $ev->occurred_at->format('Y-m-d H:i') }} {{ $ev->status }}@if($ev->message): {{ $ev->message }}@endif;
                        @endforeach
                        </small>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @can('update', $order)
        <div class="mt-3">
            <h6>{{ __('orders::orders.create_shipment') }}</h6>
            <form method="POST" action="{{ route('orders.admin.shipments.store', $order) }}">
                @csrf
                <div class="row mb-2">
                    <div class="col-md-3"><input type="text" name="carrier" class="form-control form-control-sm" placeholder="Carrier"></div>
                    <div class="col-md-3"><input type="text" name="service" class="form-control form-control-sm" placeholder="Service"></div>
                    <div class="col-md-3"><input type="text" name="tracking_number" class="form-control form-control-sm" placeholder="Tracking number"></div>
                </div>
                <div class="admin__data-grid mt-2"><div class="admin__data-grid-wrapper">
                <table class="admin__data-grid-table">
                    <thead><tr><th>Product</th><th>Qty ordered</th><th>Qty shipped</th><th>Qty to ship</th></tr></thead>
                    <tbody>
                        @foreach($order->items as $item)
                        @php $qtyOrdered = $item->qty_ordered ?: $item->quantity; $remaining = $qtyOrdered - $item->qty_shipped; @endphp
                        @if($remaining > 0)
                        <tr>
                            <td>{{ $item->product_name }}</td>
                            <td>{{ $qtyOrdered }}</td>
                            <td>{{ $item->qty_shipped }}</td>
                            <td><input type="number" name="items[{{ $item->id }}]" value="{{ $remaining }}" min="0" max="{{ $remaining }}" class="form-control form-control-sm w-25"></td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
                </div></div>
                <button type="submit" class="btn btn-primary mt-2">{{ __('orders::orders.create_shipment') }}</button>
            </form>
        </div>
        @endcan
    </div>

    <div id="history" class="tab-pane fade">
        <div class="admin__data-grid"><div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead><tr><th>Date</th><th>Action</th><th>From</th><th>To</th><th>Note</th><th>Actor / IP</th></tr></thead>
            <tbody>
                @foreach($order->orderStatusHistories as $h)
                <tr>
                    <td>{{ $h->created_at?->format('Y-m-d H:i') }}</td>
                    <td>{{ $h->action }}</td>
                    <td>{{ $h->from_status ?? '-' }}</td>
                    <td>{{ $h->to_status ?? '-' }}</td>
                    <td>{{ $h->note }}</td>
                    <td>{{ $h->actor_id ? 'User#' . $h->actor_id : '-' }} {{ $h->ip ? ' / ' . $h->ip : '' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div></div>
        @can('addNote', $order)
        <form method="POST" action="{{ route('orders.admin.add-note', $order) }}" class="mt-3">
            @csrf
            <textarea name="note" class="admin__control-text" rows="2" placeholder="{{ __('orders::orders.add_note') }}" required></textarea>
            <button type="submit" class="btn btn-primary mt-1">{{ __('orders::orders.add_note') }}</button>
        </form>
        @endcan
    </div>
</div>
@endsection
