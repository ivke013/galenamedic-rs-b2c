@extends('layouts.app')

@section('page-title', $customer->email)

@section('toolbar')
@include('partials.toolbar', [
    'title' => $customer->email,
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.customers'), 'url' => route('customers.admin.index')],
        ['label' => $customer->email, 'url' => null],
    ],
])
@endsection

@section('content')
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<ul class="nav nav-tabs mb-4" role="tablist">
    <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#overview">{{ __('customer::customer.overview') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#orders">{{ __('orders::orders.orders') }}</a></li>
    <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#addresses">{{ __('customer::customer.addresses') }}</a></li>
</ul>

<div class="tab-content">
    <div id="overview" class="tab-pane fade show active">
        <div class="row">
            <div class="col-md-6">
                <p><strong>{{ __('customer::customer.email') }}:</strong> {{ $customer->email }}</p>
                <p><strong>{{ __('customer::customer.name') }}:</strong> {{ $customer->getFullName() ?: '—' }}</p>
                <p><strong>{{ __('customer::customer.phone') }}:</strong> {{ $customer->phone ?? '—' }}</p>
                <p><strong>{{ __('customer::customer.status') }}:</strong> {{ $customer->status ?? 'active' }}</p>
                <p><strong>{{ __('customer::customer.type') }}:</strong> {{ $customer->isGuest() ? 'Guest' : 'Registered' }}</p>
                @if($customer->customerGroup)<p><strong>{{ __('customer::customer.group') }}:</strong> {{ $customer->customerGroup->name }}</p>@endif
                @if($customer->countryRelation || $customer->zip || $customer->state)
                    <p><strong>{{ __('customer::customer.country') }}:</strong> {{ $customer->countryRelation?->name ?? $customer->country ?? '—' }}</p>
                    @if($customer->zip)<p><strong>{{ __('customer::customer.zip') }}:</strong> {{ $customer->zip }}</p>@endif
                    @if($customer->state)<p><strong>{{ __('customer::customer.state') }}:</strong> {{ $customer->state }}</p>@endif
                @endif
                @if($customer->store)<p><strong>{{ __('reviews::reviews.store') }}:</strong> {{ $customer->store->name }}</p>@endif
                @if($customer->user)
                    <p><strong>{{ __('admin.users') }}:</strong> <a href="{{ route('admin.users.show', $customer->user) }}">{{ $customer->user->name ?? $customer->user->email }}</a></p>
                @endif
                @if($customer->notes)<p><strong>{{ __('customer::customer.notes') }}:</strong> {{ $customer->notes }}</p>@endif
            </div>
        </div>
        @can('customers.manage')
        <div class="mt-3">
            <a href="{{ route('orders.admin.create', ['customer_id' => $customer->id]) }}" class="btn btn-success me-2">{{ __('orders::orders.create_order') }}</a>
            <a href="{{ route('customers.admin.edit', $customer) }}" class="btn btn-primary">Edit</a>
            <form action="{{ route('customers.admin.destroy', $customer) }}" method="POST" class="d-inline ms-2" onsubmit="return confirm('{{ __('customer::customer.confirm_delete') }}');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Delete</button>
            </form>
        </div>
        @endcan
    </div>

    <div id="orders" class="tab-pane fade">
        <div class="admin__data-grid"><div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th>{{ __('orders::orders.order_number') }}</th>
                    <th>{{ __('orders::orders.status') }}</th>
                    <th>{{ __('orders::orders.placed_at') }}</th>
                    <th>{{ __('orders::orders.total') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($customer->orders as $order)
                <tr>
                    <td><a href="{{ route('orders.admin.show', $order) }}">{{ $order->order_number }}</a></td>
                    <td>{{ $order->status }}</td>
                    <td>{{ $order->placed_at?->format('d.m.Y H:i') ?? '—' }}</td>
                    <td>{{ $order->total ? number_format($order->total / 100, 2) . ' ' . ($order->currency ?? 'RSD') : '—' }}</td>
                    <td><a href="{{ route('orders.admin.show', $order) }}" class="btn btn-sm btn-light-primary">View</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        </div></div>
        @if($customer->orders->isEmpty())
            <p class="text-muted">{{ __('orders::orders.no_orders') }}</p>
        @endif
    </div>

    <div id="addresses" class="tab-pane fade">
        <div class="row">
            <div class="col-md-6">
                <h6>{{ __('customer::customer.billing_address') }}</h6>
                @php $ba = $customer->getBillingAddress(); @endphp
                @if($ba && is_array($ba))
                    <p class="mb-0">
                        @if(isset($ba['street'])){{ $ba['street'] }}<br>@endif
                        @if(isset($ba['city'])){{ $ba['city'] }}@endif
                        @if(isset($ba['postcode'])) {{ $ba['postcode'] }}@endif
                        @if(isset($ba['country']))<br>{{ $ba['country'] }}@endif
                        @if(isset($ba['phone']))<br>{{ $ba['phone'] }}@endif
                    </p>
                    @if(empty(array_filter($ba)))<p class="text-muted">—</p>@endif
                @else
                    <p class="text-muted">—</p>
                @endif
            </div>
            <div class="col-md-6">
                <h6>{{ __('customer::customer.shipping_address') }}</h6>
                @php $sa = $customer->getShippingAddress(); @endphp
                @if($sa && is_array($sa))
                    <p class="mb-0">
                        @if(isset($sa['street'])){{ $sa['street'] }}<br>@endif
                        @if(isset($sa['city'])){{ $sa['city'] }}@endif
                        @if(isset($sa['postcode'])) {{ $sa['postcode'] }}@endif
                        @if(isset($sa['country']))<br>{{ $sa['country'] }}@endif
                        @if(isset($sa['phone']))<br>{{ $sa['phone'] }}@endif
                    </p>
                    @if(empty(array_filter($sa)))<p class="text-muted">—</p>@endif
                @else
                    <p class="text-muted">—</p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
