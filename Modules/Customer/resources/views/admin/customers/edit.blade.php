@extends('layouts.app')

@section('page-title', __('customer::customer.edit') . ': ' . $customer->email)

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('customer::customer.edit') . ': ' . $customer->email,
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.customers'), 'url' => route('customers.admin.index')],
        ['label' => $customer->email, 'url' => route('customers.admin.show', $customer)],
        ['label' => __('customer::customer.edit'), 'url' => null],
    ],
])
@endsection

@include('customer::admin.customers.partials._customer-form-styles')

@section('content')
@include('customer::admin.customers.partials._customer-page-actions', ['isEdit' => true, 'customer' => $customer])

<div class="container-fluid">
    <form id="customer-form" action="{{ route('customers.admin.update', $customer) }}" method="POST">
        @csrf
        @method('PUT')
        <div class="customer-form-general" style="padding: 2rem 1.5rem 0;">
        @include('customer::admin.customers.partials._general-section', ['customer' => $customer, 'stores' => $stores, 'customerGroups' => $customerGroups ?? [], 'countries' => $countries ?? []])
        </div>

        <div class="customer-accordion mt-4">
            <div class="accordion accordion-icon-collapse" id="customerAccordion">
                @include('customer::admin.customers.partials._notes-section', ['customer' => $customer])
            </div>
        </div>
    </form>
</div>
@endsection
