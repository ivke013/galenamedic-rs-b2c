@extends('layouts.app')

@section('page-title', __('customer::customer.create'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('customer::customer.create'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.customers'), 'url' => route('customers.admin.index')],
        ['label' => __('customer::customer.create'), 'url' => null],
    ],
])
@endsection

@include('customer::admin.customers.partials._customer-form-styles')

@section('content')
@include('customer::admin.customers.partials._customer-page-actions', ['isEdit' => false])

<div class="container-fluid">
    <form id="customer-form" action="{{ route('customers.admin.store') }}" method="POST">
        @csrf
        <div class="customer-form-general" style="padding: 2rem 1.5rem 0;">
        @include('customer::admin.customers.partials._general-section', ['customer' => new \Modules\Customer\App\Models\Customer(), 'stores' => $stores, 'customerGroups' => $customerGroups ?? [], 'countries' => $countries ?? []])
        </div>

        <div class="customer-accordion mt-4">
            <div class="accordion accordion-icon-collapse" id="customerAccordion">
                @include('customer::admin.customers.partials._notes-section', ['customer' => new \Modules\Customer\App\Models\Customer()])
            </div>
        </div>
    </form>
</div>
@endsection
