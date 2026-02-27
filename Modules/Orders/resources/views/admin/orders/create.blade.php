@extends('layouts.app')

@section('page-title', __('orders::orders.create_new_order'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('orders::orders.create_new_order'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.orders'), 'url' => route('orders.admin.index')],
        ['label' => __('orders::orders.create_order'), 'url' => null],
    ],
])
@endsection

@push('styles')
<style>
.order-create-section { border: 1px solid #e3e3e3; border-radius: 0.3rem; margin-bottom: 1rem; }
.order-create-section .card-header { background: #f5f5f5; padding: 0.75rem 1.25rem; font-weight: 600; color: #303030; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; justify-content: flex-start; flex-wrap: nowrap; }
.order-create-section .card-header .bi { font-size: 1.35rem; flex-shrink: 0; margin-right: 0.35rem; }
.order-create-section .card-header h5 { margin: 0; flex-shrink: 0; }
.order-create-section .card-header .collapse-toggle { flex: 1; display: flex; align-items: center; justify-content: flex-start; text-align: left; background: none; border: none; padding: 0; cursor: pointer; font-weight: 600; color: inherit; }
.order-create-section .card-header .collapse-chevron { margin-left: auto; transition: transform 0.2s; font-size: 0.9rem; flex-shrink: 0; }
.order-create-section .card-header .collapse-toggle.collapsed + .collapse-chevron { transform: rotate(-90deg); }
.order-create-section .card-body { padding: 1.25rem; background: #fff; }
.order-create-section .address-block { padding: 1rem; background: #fafafa; border-radius: 0.25rem; border: 1px solid #e3e3e3; }
.order-create-section .address-block .form-label { font-size: 0.85rem; }
.order-create-sidebar { border: 1px solid #e3e3e3; border-radius: 0.3rem; background: #fff; }
.order-create-sidebar .order-totals-box { border: 1px solid #e3e3e3; border-radius: 0.3rem; margin-bottom: 1rem; }
.order-create-sidebar .order-totals-box .card-header { background: #f5f5f5; font-weight: 600; color: #303030; padding: 0.5rem 1rem; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; justify-content: flex-start; flex-wrap: nowrap; }
.order-create-sidebar .order-totals-box .card-header .bi { font-size: 1.2rem; flex-shrink: 0; margin-right: 0.35rem; }
.order-create-sidebar .order-totals-box .card-body { padding: 1rem; }
.sub-section-title { font-weight: 600; color: #303030; padding-bottom: 0.5rem; margin-bottom: 1rem; border-bottom: 1px solid #e3e3e3; font-size: 0.9rem; }
#order-items-table .order-item-thumb { width: 56px; height: 56px; object-fit: cover; border-radius: 0.35rem; }
#order-items-table .order-item-thumb-placeholder { width: 56px; height: 56px; background: #f0f0f0; border-radius: 0.35rem; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.65rem; }
#order-items-table .order-item-product { min-width: 0; }
#order-items-table .order-item-product .product-name { font-weight: 600; color: #333; }
#order-items-table .order-item-product .product-sku { font-size: 0.8rem; color: #6c757d; }
#order-items-table tbody tr:hover { background-color: #fafafa; }
</style>
@endpush

@section('content')
@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="row">
    {{-- Main content --}}
    <div class="col-lg-9">
        <form method="POST" action="{{ route('orders.admin.store') }}" id="order-create-form">
            @csrf

            {{-- Account Information (Overview) - First --}}
            <div class="card order-create-section">
                <div class="card-header">
                    <button type="button" class="collapse-toggle" data-bs-toggle="collapse" data-bs-target="#collapseAccount" aria-expanded="true" aria-controls="collapseAccount">
                        <i class="bi bi-person"></i>
                        <h5 class="mb-0 ms-2">{{ __('orders::orders.overview') }}</h5>
                    </button>
                    <i class="bi bi-chevron-down collapse-chevron" aria-hidden="true"></i>
                </div>
                <div class="collapse show" id="collapseAccount">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-lg-4">
                            <label class="form-label">{{ __('admin.customers') }}</label>
                            <div class="d-flex gap-2 mb-2">
                                <select name="customer_id" id="customer-select" class="form-select flex-grow-1">
                                    <option value="">-- {{ __('orders::orders.create_new_guest') }} --</option>
                                    @foreach($customers ?? [] as $c)
                                        @php
                                            $locale = config('app.fallback_locale', 'en');
                                            $cFirst = is_array($c->first_name ?? null) ? ($c->first_name[$locale] ?? $c->first_name['en'] ?? '') : (string)($c->first_name ?? '');
                                            $cLast = is_array($c->last_name ?? null) ? ($c->last_name[$locale] ?? $c->last_name['en'] ?? '') : (string)($c->last_name ?? '');
                                            $b = is_array($c->billing_address ?? null) ? $c->billing_address : [];
                                            $cAddr = trim(($b['street'] ?? '') . ', ' . ($b['city'] ?? '') . ' ' . ($b['zip'] ?? ''));
                                        @endphp
                                        <option value="{{ $c->id }}" data-email="{{ $c->email }}" data-first-name="{{ $cFirst }}" data-last-name="{{ $cLast }}" data-phone="{{ $c->phone ?? '' }}" data-address="{{ $cAddr }}"
                                            {{ ($customer ?? null)?->id == $c->id ? 'selected' : '' }}>
                                            {{ $c->email }} @if($c->getFullName()) ({{ $c->getFullName() }}) @endif
                                        </option>
                                    @endforeach
                                </select>
                                <button type="button" class="btn btn-light btn-sm border border-secondary" data-bs-toggle="modal" data-bs-target="#newCustomerModal" title="{{ __('orders::orders.new_customer', [], 'New Customer') }}">
                                    <i class="bi bi-plus-lg me-1"></i>{{ __('orders::orders.add') }}
                                </button>
                            </div>
                            <input type="text" id="customer-search-input" class="form-control form-control-sm mt-1" placeholder="{{ __('admin.search_placeholder') }} ({{ __('orders::orders.email') }}, {{ __('customer::customer.name') }})">
                            <div id="customer-search-results" class="list-group mt-1 border rounded" style="max-height: 180px; overflow-y: auto; display: none;"></div>
                            <button type="button" class="btn btn-outline-secondary btn-sm mt-1" id="customer-clear-btn">{{ __('orders::orders.create_new_guest') }}</button>
                        </div>
                        <div class="col-lg-8">
                            <div class="row g-2">
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('customer::customer.first_name') }} (Ime)</label>
                                    <input type="text" id="customer-first-name" class="form-control" value="{{ ($customer ?? null) ? (is_array($customer->first_name ?? null) ? ($customer->first_name[config('app.fallback_locale')] ?? '') : (string)($customer->first_name ?? '')) : old('billing_first_name') }}" placeholder="{{ __('customer::customer.first_name') }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('customer::customer.last_name') }} (Prezime)</label>
                                    <input type="text" id="customer-last-name" class="form-control" value="{{ ($customer ?? null) ? (is_array($customer->last_name ?? null) ? ($customer->last_name[config('app.fallback_locale')] ?? '') : (string)($customer->last_name ?? '')) : old('billing_last_name') }}" placeholder="{{ __('customer::customer.last_name') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('orders::orders.email') }} <span class="text-danger">*</span></label>
                                    <input type="email" name="customer_email" id="customer-email" class="form-control" value="{{ ($customer ?? null)?->email ?? old('customer_email') }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('orders::orders.address') }} (Adresa)</label>
                                    <input type="text" id="customer-address" class="form-control" placeholder="{{ __('orders::orders.street_address') }}" value="{{ ($customer ?? null) && is_array($customer->billing_address ?? null) ? trim(($customer->billing_address['street'] ?? '') . ', ' . ($customer->billing_address['city'] ?? '') . ' ' . ($customer->billing_address['zip'] ?? '')) : '' }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('customer::customer.phone') }} (Kontakt)</label>
                                    <input type="text" name="customer_phone" id="customer-phone" class="form-control" value="{{ ($customer ?? null)?->phone ?? '' }}" placeholder="{{ __('customer::customer.phone') }}">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">{{ __('reviews::reviews.store') }} <span class="text-danger">*</span></label>
                                    <select name="store_id" id="store-id-select" class="form-select" required>
                                        @foreach($stores ?? [] as $s)
                                            <option value="{{ $s->id }}" data-currency="{{ $s->currency ?? 'RSD' }}" {{ ($s->is_default ?? false) ? 'selected' : '' }}>{{ $s->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </div>

            {{-- Items Ordered --}}
            <div class="card order-create-section">
                <div class="card-header">
                    <button type="button" class="collapse-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#collapseItems" aria-expanded="false" aria-controls="collapseItems">
                        <i class="bi bi-cart3"></i>
                        <h5 class="mb-0 ms-2">{{ __('orders::orders.items') }}</h5>
                    </button>
                    <i class="bi bi-chevron-down collapse-chevron" aria-hidden="true"></i>
                </div>
                <div class="collapse" id="collapseItems">
                <div class="card-body">
                    <div class="mb-3 d-flex gap-2 flex-wrap justify-content-end">
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#addBySkuModal">{{ __('orders::orders.add_products_by_sku') }}</button>
                        <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#addProductsModal">{{ __('orders::orders.add_products') }}</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover align-middle mb-0" id="order-items-table">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;" class="text-center">#</th>
                                    <th style="width: 70px;" class="text-center">{{ __('catalog::catalog.thumbnail', [], 'Image') }}</th>
                                    <th class="text-start">{{ __('orders::orders.product') }}</th>
                                    <th class="text-end" style="width: 110px;">{{ __('orders::orders.price') }}</th>
                                    <th class="text-center" style="width: 90px;">{{ __('orders::orders.qty') }}</th>
                                    <th class="text-end" style="width: 110px;">{{ __('orders::orders.subtotal') }}</th>
                                    <th style="width: 56px;" class="text-center"></th>
                                </tr>
                            </thead>
                            <tbody id="order-items-tbody">
                                <tr id="no-items-row">
                                    <td colspan="7" class="text-center text-muted py-5">{{ __('orders::orders.no_items') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                </div>
            </div>

            {{-- Address Information --}}
            <div class="card order-create-section">
                <div class="card-header">
                    <button type="button" class="collapse-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#collapseAddress" aria-expanded="false" aria-controls="collapseAddress">
                        <i class="bi bi-geo-alt"></i>
                        <h5 class="mb-0 ms-2">{{ __('orders::orders.address') }}</h5>
                    </button>
                    <i class="bi bi-chevron-down collapse-chevron" aria-hidden="true"></i>
                </div>
                <div class="collapse" id="collapseAddress">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="sub-section-title">{{ __('orders::orders.billing_address') }}</div>
                            @include('orders::admin.orders.partials._address-fields', [
                                'prefix' => 'billing_',
                                'countries' => $countries ?? [],
                                'showSameAsBilling' => false,
                                'customer' => $customer ?? null,
                            ])
                        </div>
                        <div class="col-md-6">
                            <div class="sub-section-title">{{ __('orders::orders.shipping_address') }}</div>
                            <div id="shipping-address-block">
                                @include('orders::admin.orders.partials._address-fields', [
                                    'prefix' => 'shipping_',
                                    'countries' => $countries ?? [],
                                    'showSameAsBilling' => true,
                                    'customer' => $customer ?? null,
                                ])
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </div>

            {{-- Payment & Shipping --}}
            <div class="card order-create-section">
                <div class="card-header">
                    <button type="button" class="collapse-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#collapsePayment" aria-expanded="false" aria-controls="collapsePayment">
                        <i class="bi bi-credit-card"></i>
                        <h5 class="mb-0 ms-2">{{ __('orders::orders.payment_shipping') }}</h5>
                    </button>
                    <i class="bi bi-chevron-down collapse-chevron" aria-hidden="true"></i>
                </div>
                <div class="collapse" id="collapsePayment">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">{{ __('orders::orders.payment_method') }}</label>
                            <select name="payment_method" class="form-select">
                                <option value="">--</option>
                                <option value="bank_transfer">{{ __('orders::orders.bank_transfer') }}</option>
                                <option value="cod">{{ __('orders::orders.cod') }}</option>
                                <option value="card">{{ __('orders::orders.card') }}</option>
                                <option value="other">{{ __('orders::orders.other') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('orders::orders.shipping_method') }}</label>
                            <select name="shipping_method" class="form-select">
                                <option value="">--</option>
                                <option value="standard">{{ __('orders::orders.standard') }}</option>
                                <option value="express">{{ __('orders::orders.express') }}</option>
                                <option value="pickup">{{ __('orders::orders.pickup') }}</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">{{ __('orders::orders.shipping_cost') }}</label>
                            <input type="number" name="shipping_cost" id="shipping-cost" class="form-control" value="{{ old('shipping_cost', 0) }}" step="0.01" min="0">
                        </div>
                    </div>
                </div>
                </div>
            </div>

            {{-- Order Comment --}}
            <div class="card order-create-section">
                <div class="card-header">
                    <button type="button" class="collapse-toggle collapsed" data-bs-toggle="collapse" data-bs-target="#collapseComment" aria-expanded="false" aria-controls="collapseComment">
                        <i class="bi bi-chat-left-text"></i>
                        <h5 class="mb-0 ms-2">{{ __('orders::orders.order_comment') }}</h5>
                    </button>
                    <i class="bi bi-chevron-down collapse-chevron" aria-hidden="true"></i>
                </div>
                <div class="collapse" id="collapseComment">
                <div class="card-body">
                    <label class="form-label">{{ __('orders::orders.order_comment') }}</label>
                    <textarea name="order_comment" class="form-control" rows="2" placeholder="{{ __('orders::orders.order_comments_placeholder') }}">{{ old('order_comment') }}</textarea>
                </div>
                </div>
            </div>
        </form>
    </div>

    {{-- Sidebar --}}
    <div class="col-lg-3">
        <div class="card sticky-top order-create-sidebar" style="top: 1rem;">
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('orders::orders.order_currency') }}</label>
                    <select id="order-currency" class="form-select" disabled>
                        @foreach($stores ?? [] as $s)
                            <option value="{{ $s->currency ?? 'RSD' }}" {{ ($s->is_default ?? false) ? 'selected' : '' }}>{{ $s->currency ?? 'RSD' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="card order-totals-box mb-3">
                    <div class="card-header">
                        <i class="bi bi-cash-stack"></i>
                        {{ __('orders::orders.order_total') }}
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>{{ __('orders::orders.subtotal') }}:</span>
                            <span id="display-subtotal" class="fw-semibold">0,00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>{{ __('orders::orders.shipping_cost') }}:</span>
                            <span id="display-shipping" class="fw-semibold">0,00</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold fs-6">{{ __('orders::orders.grand_total') }}:</span>
                            <span id="display-grand-total" class="fw-bold fs-5">0,00</span>
                        </div>
                    </div>
                </div>
                <div class="d-grid gap-2">
                    <button type="submit" form="order-create-form" class="btn btn-primary btn-lg">{{ __('orders::orders.submit_order') }}</button>
                    <a href="{{ route('orders.admin.index') }}" class="btn btn-outline-secondary">{{ __('orders::orders.cancel') }}</a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Add by SKU Modal --}}
<div class="modal fade" id="addBySkuModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('orders::orders.add_products_by_sku') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">{{ __('orders::orders.sku_quantity_hint') }}</p>
                <textarea id="sku-input" class="form-control" rows="5" placeholder="SKU001, 2&#10;SKU002, 1"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('orders::orders.cancel') }}</button>
                <button type="button" class="btn btn-primary" id="add-by-sku-btn">{{ __('orders::orders.add') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- New Customer Modal --}}
<div class="modal fade" id="newCustomerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('orders::orders.new_customer', [], 'New Customer') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('customer::customer.email') }} <span class="text-danger">*</span></label>
                        <input type="email" id="new-customer-email" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('customer::customer.phone') }}</label>
                        <input type="text" id="new-customer-phone" class="form-control">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label">{{ __('customer::customer.first_name') }} (Ime) <span class="text-danger">*</span></label>
                        <input type="text" id="new-customer-first-name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">{{ __('customer::customer.last_name') }} (Prezime) <span class="text-danger">*</span></label>
                        <input type="text" id="new-customer-last-name" class="form-control" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('customer::customer.company') }}</label>
                    <input type="text" id="new-customer-company" class="form-control">
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('orders::orders.street_address') }} (Adresa)</label>
                    <input type="text" id="new-customer-street" class="form-control" placeholder="{{ __('orders::orders.street_address') }}">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-md-4">
                        <label class="form-label">{{ __('orders::orders.city') }}</label>
                        <input type="text" id="new-customer-city" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('orders::orders.zip') }}</label>
                        <input type="text" id="new-customer-zip" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">{{ __('orders::orders.country') }}</label>
                        <select id="new-customer-country" class="form-select">
                            <option value="">{{ __('orders::orders.please_select') }}</option>
                            @foreach($countries ?? [] as $co)
                                <option value="{{ $co->code }}">{{ $co->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('customer::customer.notes') }}</label>
                    <textarea id="new-customer-notes" class="form-control" rows="2"></textarea>
                </div>
                <div id="new-customer-error" class="text-danger small mt-2" style="display:none;"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('orders::orders.cancel') }}</button>
                <button type="button" class="btn btn-outline-secondary" id="new-customer-save-btn">{{ __('orders::orders.add') }}</button>
            </div>
        </div>
    </div>
</div>

{{-- Add Products Modal --}}
<div class="modal fade" id="addProductsModal" tabindex="-1">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('orders::orders.add_products') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="product-search-input" class="form-control mb-3" placeholder="{{ __('catalog::catalog.search_products_placeholder', [], 'Search by name or SKU...') }}">
                <div id="product-search-results" class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <p id="product-search-hint" class="text-muted small mb-0">{{ __('orders::orders.type_to_search') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function() {
    const productsSearchUrl = '{{ route("catalog.products.search") }}';
    const customersSearchUrl = '{{ route("customers.admin.search") }}';
    const customersShowJsonUrl = '{{ url("admin/customers") }}';
    const customersQuickStoreUrl = '{{ route("customers.admin.quick-store") }}';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
    const t = {
        addOneProductRequired: @json(__('orders::orders.add_one_product_required')),
        typeToSearch: @json(__('orders::orders.type_to_search')),
        noProductsFound: @json(__('orders::orders.no_products_found')),
        add: @json(__('orders::orders.add')),
        noItems: @json(__('orders::orders.no_items'))
    };
    const items = [];

    function addItem(productId, name, sku, price, qty, imageUrl) {
        const existing = items.find(i => i.product_id == productId);
        if (existing) {
            existing.quantity += parseInt(qty, 10) || 1;
        } else {
            items.push({
                product_id: productId,
                product_name: name,
                product_sku: sku,
                price: parseFloat(price) || 0,
                quantity: parseInt(qty, 10) || 1,
                image_url: imageUrl || null
            });
        }
        renderItems();
    }

    function removeItem(index) {
        items.splice(index, 1);
        renderItems();
    }

    function renderItems() {
        const tbody = document.getElementById('order-items-tbody');
        if (items.length === 0) {
            tbody.innerHTML = '<tr id="no-items-row"><td colspan="7" class="text-center text-muted py-5">' + t.noItems + '</td></tr>';
            updateTotals(0, 0);
            return;
        }
        let html = '';
        items.forEach((item, idx) => {
            const subtotalVal = item.price * item.quantity;
            const imgUrl = (item.image_url && typeof item.image_url === 'string') ? item.image_url.replace(/"/g, '&quot;') : '';
            const img = imgUrl ? '<img src="' + imgUrl + '" alt="" class="order-item-thumb">' : '<div class="order-item-thumb-placeholder">{{ __("catalog::catalog.no_image", [], "No image") }}</div>';
            html += '<tr data-idx="' + idx + '">' +
                '<td class="text-center py-2 text-muted fw-medium">' + (idx + 1) + '</td>' +
                '<td class="text-center py-2">' + img + '</td>' +
                '<td class="text-start order-item-product py-2">' +
                '<div class="product-name">' + escapeHtml(item.product_name || '') + '</div>' +
                '<div class="product-sku">' + escapeHtml(item.product_sku || '') + '</div>' +
                '</td>' +
                '<td class="text-end py-2"><input type="number" step="0.01" min="0" class="form-control form-control-sm item-price text-end" value="' + item.price + '" data-idx="' + idx + '" style="width:90px"></td>' +
                '<td class="text-center py-2"><input type="number" min="1" class="form-control form-control-sm item-qty" value="' + item.quantity + '" data-idx="' + idx + '" style="width:70px"></td>' +
                '<td class="text-end py-2 fw-semibold item-subtotal">' + formatMoney(subtotalVal) + '</td>' +
                '<td class="text-center py-2"><button type="button" class="btn btn-sm btn-outline-danger remove-item" data-idx="' + idx + '" title="{{ __("orders::orders.remove", [], "Remove") }}"><i class="bi bi-trash"></i></button></td>' +
                '</tr>';
        });
        tbody.innerHTML = html;
        items.forEach((item, idx) => {
            tbody.querySelector('input.item-price[data-idx="' + idx + '"]').addEventListener('input', function() {
                items[idx].price = parseFloat(this.value) || 0;
                renderItems();
            });
            tbody.querySelector('input.item-qty[data-idx="' + idx + '"]').addEventListener('input', function() {
                items[idx].quantity = parseInt(this.value, 10) || 1;
                renderItems();
            });
            tbody.querySelector('button.remove-item[data-idx="' + idx + '"]').addEventListener('click', function() {
                removeItem(idx);
            });
        });
        syncFormInputs();
        updateTotals();
    }

    function syncFormInputs() {
        const container = document.querySelector('#order-create-form');
        container.querySelectorAll('input[name^="items["]').forEach(el => el.remove());
        items.forEach((item, idx) => {
            const prefix = 'items[' + idx + ']';
            ['product_id', 'quantity', 'price'].forEach(k => {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = prefix + '[' + k + ']';
                inp.value = item[k];
                container.appendChild(inp);
            });
        });
    }

    function formatMoney(num) {
        const n = parseFloat(num) || 0;
        const parts = n.toFixed(2).split('.');
        parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return parts.join(',');
    }

    function updateTotals() {
        let subtotal = 0;
        items.forEach(i => { subtotal += i.price * i.quantity; });
        const shipping = parseFloat(document.getElementById('shipping-cost').value) || 0;
        const grandTotal = subtotal + shipping;
        document.getElementById('display-subtotal').textContent = formatMoney(subtotal);
        document.getElementById('display-shipping').textContent = formatMoney(shipping);
        document.getElementById('display-grand-total').textContent = formatMoney(grandTotal);
    }

    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    document.getElementById('shipping-cost').addEventListener('input', updateTotals);
    document.getElementById('store-id-select').addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        const currency = opt?.dataset?.currency || 'RSD';
        const orderCurrency = document.getElementById('order-currency');
        orderCurrency.value = currency;
    });

    document.getElementById('order-create-form').addEventListener('submit', function(e) {
        syncFormInputs();
        const fn = document.getElementById('customer-first-name');
        const ln = document.getElementById('customer-last-name');
        const ph = document.getElementById('customer-phone');
        const bfn = document.querySelector('[name="billing_first_name"]');
        const bln = document.querySelector('[name="billing_last_name"]');
        const bph = document.querySelector('[name="billing_phone"]');
        if (fn && fn.value && bfn) bfn.value = fn.value;
        if (ln && ln.value && bln) bln.value = ln.value;
        if (ph && ph.value && bph) bph.value = ph.value;
        if (items.length === 0) {
            e.preventDefault();
            alert(t.addOneProductRequired);
            return false;
        }
    });

    @if($customer ?? null)
    const customerAddresses = {
        billing: @json($customer->billing_address ?? []),
        shipping: @json($customer->shipping_address ?? $customer->billing_address ?? [])
    };
    function fillAddress(prefix, addr) {
        if (!addr || typeof addr !== 'object') return;
        const fields = ['name_prefix','first_name','middle_name','last_name','name_suffix','company','street','country','state','city','zip','postcode','phone','fax','vat_number'];
        fields.forEach(f => {
            const name = prefix + (f === 'postcode' ? 'zip' : f);
            const el = document.querySelector('[name="' + name + '"]');
            if (el) {
                const v = addr[f] ?? addr['zip'] ?? (f === 'postcode' ? addr['zip'] : '');
                el.value = v || '';
            }
        });
    }
    document.querySelectorAll('.select-existing-address').forEach(function(sel) {
        sel.addEventListener('change', function() {
            const prefix = this.dataset.prefix;
            const val = this.value;
            if (val === 'billing') fillAddress(prefix, customerAddresses.billing);
            else if (val === 'shipping') fillAddress(prefix, customerAddresses.shipping);
        });
    });
    if (Object.keys(customerAddresses.billing || {}).length) {
        fillAddress('billing_', customerAddresses.billing);
    }
    document.querySelectorAll('.btn-add-new-address').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const block = this.closest('.address-block');
            const sel = block.querySelector('.select-existing-address');
            if (sel) sel.value = 'new';
            block.querySelectorAll('.address-fields input, .address-fields select').forEach(el => { el.value = ''; });
        });
    });
    @endif
    document.getElementById('same-as-billing')?.addEventListener('change', function() {
        const form = document.getElementById('shipping-address-form');
        if (form) {
            form.style.display = this.checked ? 'none' : '';
            form.querySelectorAll('[required]').forEach(el => { el.required = !this.checked; });
        }
    });
    (function() {
        const cb = document.getElementById('same-as-billing');
        const form = document.getElementById('shipping-address-form');
        if (cb && form) {
            form.style.display = cb.checked ? 'none' : '';
            form.querySelectorAll('[required]').forEach(el => { el.required = !cb.checked; });
        }
    })();
    function fillOverviewFields(c) {
        const sel = document.getElementById('customer-select');
        const opt = sel ? Array.from(sel.options).find(o => o.value == c.id) : null;
        if (!opt && c.id && sel) {
            const newOpt = document.createElement('option');
            newOpt.value = c.id;
            newOpt.dataset.email = c.email || '';
            newOpt.dataset.firstName = c.first_name || '';
            newOpt.dataset.lastName = c.last_name || '';
            newOpt.dataset.phone = c.phone || '';
            newOpt.dataset.address = c.address || (c.billing_address ? [c.billing_address.street, c.billing_address.city, c.billing_address.zip].filter(Boolean).join(', ') : '');
            newOpt.textContent = (c.email || '') + (c.first_name || c.last_name ? ' (' + [c.first_name, c.last_name].filter(Boolean).join(' ') + ')' : '');
            sel.appendChild(newOpt);
        }
        if (sel) sel.value = c.id || '';
        document.getElementById('customer-email').value = c.email || '';
        document.getElementById('customer-email').required = !c.id;
        document.getElementById('customer-first-name').value = c.first_name || '';
        document.getElementById('customer-last-name').value = c.last_name || '';
        document.getElementById('customer-address').value = c.address || (c.billing_address ? [c.billing_address.street, c.billing_address.city, c.billing_address.zip].filter(Boolean).join(', ') : '');
        document.getElementById('customer-phone').value = c.phone || '';
    }
    function fillAddress(prefix, addr) {
        if (!addr || typeof addr !== 'object') return;
        const fields = ['name_prefix','first_name','middle_name','last_name','name_suffix','company','street','country','state','city','zip','postcode','phone','fax','vat_number'];
        fields.forEach(f => {
            const name = prefix + (f === 'postcode' ? 'zip' : f);
            const el = document.querySelector('[name="' + name + '"]');
            if (el) {
                const v = addr[f] ?? (f === 'postcode' ? addr['zip'] : '');
                el.value = v || '';
            }
        });
    }
    function selectCustomer(c) {
        fillOverviewFields(c);
        if (c.billing_address && Object.keys(c.billing_address).length) fillAddress('billing_', c.billing_address);
        if (c.shipping_address && Object.keys(c.shipping_address).length) fillAddress('shipping_', c.shipping_address);
        const resEl = document.getElementById('customer-search-results');
        if (resEl) { resEl.style.display = 'none'; resEl.innerHTML = ''; }
    }
    document.getElementById('customer-select').addEventListener('change', function() {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) {
            document.getElementById('customer-email').value = '';
            document.getElementById('customer-email').required = true;
            document.getElementById('customer-first-name').value = '';
            document.getElementById('customer-last-name').value = '';
            document.getElementById('customer-address').value = '';
            document.getElementById('customer-phone').value = '';
            return;
        }
        fetch(customersShowJsonUrl + '/' + opt.value + '/json')
            .then(r => r.json())
            .then(c => { selectCustomer(c); })
            .catch(() => {
                const c = {
                    id: opt.value,
                    email: opt.dataset.email || '',
                    first_name: opt.dataset.firstName || '',
                    last_name: opt.dataset.lastName || '',
                    phone: opt.dataset.phone || '',
                    address: opt.dataset.address || '',
                };
                selectCustomer(c);
            });
    });
    let customerSearchTimeout;
    document.getElementById('customer-search-input').addEventListener('input', function() {
        clearTimeout(customerSearchTimeout);
        const q = this.value.trim();
        const resultsEl = document.getElementById('customer-search-results');
        if (!resultsEl) return;
        if (!q || q.length < 2) {
            resultsEl.style.display = 'none';
            resultsEl.innerHTML = '';
            return;
        }
        customerSearchTimeout = setTimeout(() => {
            fetch(customersSearchUrl + '?q=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(list => {
                    if (!Array.isArray(list) || list.length === 0) {
                        resultsEl.innerHTML = '<div class="list-group-item text-muted small py-3">{{ __("orders::orders.no_products_found", [], "No results") }}</div>';
                        resultsEl.style.display = 'block';
                        return;
                    }
                    resultsEl.innerHTML = list.map(c => {
                        const addr = String(c.address || '').substring(0, 40);
                        return '<a href="#" class="list-group-item list-group-item-action customer-row" data-id="' + c.id + '">' +
                            '<div class="d-flex justify-content-between"><strong>' + escapeHtml(c.first_name || '') + ' ' + escapeHtml(c.last_name || '') + '</strong><small>' + escapeHtml(c.email || '') + '</small></div>' +
                            '<small class="text-muted">' + escapeHtml(addr || '') + (c.phone ? ' | ' + escapeHtml(c.phone) : '') + '</small></a>';
                    }).join('');
                    resultsEl.style.display = 'block';
                    resultsEl.querySelectorAll('.customer-row').forEach(row => {
                        row.addEventListener('click', function(e) {
                            e.preventDefault();
                            const id = this.dataset.id;
                            if (id) fetch(customersShowJsonUrl + '/' + id + '/json').then(r => r.json()).then(c => { selectCustomer(c); });
                        });
                    });
                })
                .catch(() => {
                    resultsEl.innerHTML = '<div class="list-group-item text-danger small py-3">Error</div>';
                    resultsEl.style.display = 'block';
                });
        }, 300);
    });
    document.getElementById('customer-clear-btn').addEventListener('click', function() {
        const sel = document.getElementById('customer-select');
        if (sel) sel.value = '';
        document.getElementById('customer-email').value = '';
        document.getElementById('customer-email').required = true;
        document.getElementById('customer-first-name').value = '';
        document.getElementById('customer-last-name').value = '';
        document.getElementById('customer-address').value = '';
        document.getElementById('customer-phone').value = '';
        document.getElementById('customer-search-input').value = '';
        const resEl = document.getElementById('customer-search-results');
        if (resEl) { resEl.style.display = 'none'; resEl.innerHTML = ''; }
    });
    document.getElementById('new-customer-save-btn').addEventListener('click', function() {
        const email = document.getElementById('new-customer-email').value.trim();
        const firstName = document.getElementById('new-customer-first-name').value.trim();
        const lastName = document.getElementById('new-customer-last-name').value.trim();
        const phone = document.getElementById('new-customer-phone').value.trim();
        const company = document.getElementById('new-customer-company')?.value?.trim() || '';
        const street = document.getElementById('new-customer-street')?.value?.trim() || '';
        const city = document.getElementById('new-customer-city')?.value?.trim() || '';
        const zip = document.getElementById('new-customer-zip')?.value?.trim() || '';
        const country = document.getElementById('new-customer-country')?.value?.trim() || '';
        const notes = document.getElementById('new-customer-notes')?.value?.trim() || '';
        const storeId = document.getElementById('store-id-select').value;
        const errEl = document.getElementById('new-customer-error');
        if (!email || !firstName || !lastName) { errEl.textContent = '{{ __("validation.required", ["attribute" => "Email"]) }}'; errEl.style.display = 'block'; return; }
        errEl.style.display = 'none';
        const payload = { email, first_name: firstName, last_name: lastName, phone, store_id: storeId || undefined };
        if (company) payload.company = company;
        if (street) payload.street = street;
        if (city) payload.city = city;
        if (zip) payload.zip = zip;
        if (country) payload.country = country;
        if (notes) payload.notes = notes;
        fetch(customersQuickStoreUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(payload)
        }).then(r => r.json()).then(data => {
            if (data.success && data.customer) {
                selectCustomer(data.customer);
                bootstrap.Modal.getInstance(document.getElementById('newCustomerModal'))?.hide();
                ['new-customer-email','new-customer-first-name','new-customer-last-name','new-customer-phone','new-customer-company','new-customer-street','new-customer-city','new-customer-zip','new-customer-notes'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el) el.value = '';
                });
                const countryEl = document.getElementById('new-customer-country');
                if (countryEl) countryEl.value = '';
            } else { errEl.textContent = data.message || 'Error'; errEl.style.display = 'block'; }
        }).catch(() => { errEl.textContent = 'Error'; errEl.style.display = 'block'; });
    });

    const sameAsBillingEl = document.getElementById('same-as-billing');
    const shippingFormEl = document.getElementById('shipping-address-form');
    if (sameAsBillingEl && shippingFormEl) {
        sameAsBillingEl.addEventListener('change', function() {
            shippingFormEl.style.display = this.checked ? 'none' : 'block';
        });
        shippingFormEl.style.display = sameAsBillingEl.checked ? 'none' : 'block';
    }

    document.getElementById('add-by-sku-btn').addEventListener('click', function() {
        const text = document.getElementById('sku-input').value.trim();
        if (!text) return;
        const lines = text.split(/\n/).filter(l => l.trim());
        let count = 0;
        lines.forEach(line => {
            const parts = line.split(/[,;\t]/).map(p => p.trim()).filter(Boolean);
            if (parts.length >= 1) {
                const sku = parts[0];
                const qty = parseInt(parts[1], 10) || 1;
                fetch(productsSearchUrl + '?search=' + encodeURIComponent(sku))
                    .then(r => r.json())
                    .then(products => {
                        const p = products.find(x => (x.sku || '').toLowerCase() === sku.toLowerCase()) || products[0];
                        if (p) {
                            addItem(p.id, p.name, p.sku, p.price, qty, p.image_url || null);
                            count++;
                        }
                    });
            }
        });
        bootstrap.Modal.getInstance(document.getElementById('addBySkuModal')).hide();
        document.getElementById('sku-input').value = '';
    });

    const availabilityLabels = { available: @json(__('catalog::catalog.stock_in_stock', [], 'In stock')), on_request: @json(__('On request')), unavailable: @json(__('catalog::catalog.stock_out_of_stock', [], 'Out of stock')) };
    let searchTimeout;
    document.getElementById('product-search-input').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const q = this.value.trim();
        const resultsEl = document.getElementById('product-search-results');
        if (!q) {
            resultsEl.innerHTML = '<p id="product-search-hint" class="text-muted small mb-0">' + t.typeToSearch + '</p>';
            return;
        }
        searchTimeout = setTimeout(() => {
            resultsEl.innerHTML = '<p class="text-muted small mb-0"><span class="spinner-border spinner-border-sm me-1" role="status"></span>{{ __("orders::orders.searching", [], "Searching...") }}</p>';
            fetch(productsSearchUrl + '?search=' + encodeURIComponent(q))
                .then(r => r.json())
                .then(products => {
                    if (!Array.isArray(products)) {
                        resultsEl.innerHTML = '<p class="text-muted small mb-0">' + t.noProductsFound + '</p>';
                        return;
                    }
                    if (products.length === 0) {
                        resultsEl.innerHTML = '<p class="text-muted small mb-0">' + t.noProductsFound + '</p>';
                        return;
                    }
                    const thead = '<table class="table table-hover table-sm align-middle mb-0"><thead class="table-light"><tr>' +
                        '<th style="width:56px">{{ __("catalog::catalog.thumbnail", [], "Image") }}</th>' +
                        '<th>{{ __("orders::orders.product") }}</th>' +
                        '<th class="text-start">{{ __("catalog::catalog.type", [], "Type") }}</th>' +
                        '<th class="text-center">{{ __("catalog::catalog.stock_status", [], "Stock") }}</th>' +
                        '<th class="text-end" style="width:90px">{{ __("orders::orders.price") }}</th>' +
                        '<th class="text-center" style="width:80px">{{ __("orders::orders.qty") }}</th>' +
                        '<th style="width:90px"></th></tr></thead><tbody>';
                    const rows = products.map(p => {
                        const imgUrl = (p.image_url && typeof p.image_url === 'string') ? p.image_url.replace(/"/g, '&quot;') : '';
                        const img = imgUrl ? '<img src="' + imgUrl + '" alt="" class="rounded" style="width:48px;height:48px;object-fit:cover">' : '<div class="bg-light rounded d-flex align-items-center justify-content-center text-muted" style="width:48px;height:48px;font-size:0.7rem">{{ __("catalog::catalog.no_image", [], "No image") }}</div>';
                        const stock = availabilityLabels[p.availability] || p.availability || '-';
                        const typeLabel = (p.type || 'simple').charAt(0).toUpperCase() + (p.type || 'simple').slice(1);
                        return '<tr><td>' + img + '</td><td><div class="fw-medium">' + escapeHtml(p.name || '') + '</div><small class="text-muted">' + escapeHtml(p.sku || '') + '</small></td>' +
                            '<td class="text-start"><span class="badge bg-secondary">' + escapeHtml(typeLabel) + '</span></td>' +
                            '<td class="text-center"><small>' + escapeHtml(stock) + '</small></td>' +
                            '<td class="text-end fw-semibold">' + (p.price != null ? parseFloat(p.price).toFixed(2) : '0.00') + '</td>' +
                            '<td class="text-center"><input type="number" min="1" value="1" class="form-control form-control-sm qty-input" style="width:60px" data-id="' + p.id + '"></td>' +
                            '<td><button type="button" class="btn btn-sm btn-primary add-product-btn" data-id="' + p.id + '" data-name="' + escapeHtml(p.name || '') + '" data-sku="' + escapeHtml(p.sku || '') + '" data-price="' + (p.price != null ? p.price : 0) + '" data-image-url="' + (p.image_url ? String(p.image_url).replace(/"/g, '&quot;') : '') + '">' + t.add + '</button></td></tr>';
                    });
                    resultsEl.innerHTML = thead + rows.join('') + '</tbody></table>';
                    resultsEl.querySelectorAll('.add-product-btn').forEach(btn => {
                        btn.addEventListener('click', function() {
                            const id = this.dataset.id;
                            const qtyInp = resultsEl.querySelector('.qty-input[data-id="' + id + '"]');
                            addItem(this.dataset.id, this.dataset.name, this.dataset.sku, this.dataset.price, qtyInp ? qtyInp.value : 1, this.dataset.imageUrl || null);
                            bootstrap.Modal.getInstance(document.getElementById('addProductsModal'))?.hide();
                        });
                    });
                })
                .catch(() => {
                    resultsEl.innerHTML = '<p class="text-danger small mb-0">' + t.noProductsFound + '</p>';
                });
        }, 300);
    });
})();
</script>
@endpush
@endsection
