@extends('layouts.app')

@section('page-title', __('orders::orders.create_credit_memo'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('orders::orders.create_credit_memo'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('orders::orders.credit_memos'), 'url' => route('orders.admin.credit-memos.index')],
        ['label' => __('orders::orders.create_credit_memo'), 'url' => null],
    ],
])
@endsection

@push('styles')
<style>
.credit-memo-create-section { border: 1px solid #e3e3e3; border-radius: 0.35rem; margin-bottom: 1rem; }
.credit-memo-create-section .card-header { background: #f5f5f5; padding: 0.75rem 1.25rem; font-weight: 600; color: #303030; border-bottom: 1px solid #e3e3e3; display: flex; align-items: center; }
.credit-memo-create-section .card-header .bi { font-size: 1.35rem; flex-shrink: 0; margin-right: 0.35rem; }
.credit-memo-create-section .card-body { padding: 1.25rem; background: #fff; }
.credit-memo-create-section .form-label { font-weight: 500; color: #303030; }
#credit-memo-items-table tbody tr:hover { background-color: #fafafa; }
.cm-order-info-value { font-weight: 600; color: #303030; }
.cm-order-info-label { font-size: 0.8rem; color: #6c757d; margin-bottom: 0.15rem; }
.cm-totals-sidebar { position: sticky; top: 1rem; }
.cm-totals-box { border: 1px solid #e3e3e3; border-radius: 0.35rem; background: #fff; }
.cm-totals-box .card-header { background: #f8f9fa; font-weight: 600; padding: 0.75rem 1rem; border-bottom: 1px solid #e3e3e3; }
.cm-totals-box .card-body { padding: 1rem; }
.cm-totals-row { display: flex; justify-content: space-between; margin-bottom: 0.5rem; }
.cm-totals-row.grand { font-weight: 700; font-size: 1.1rem; margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #e3e3e3; }
.cm-item-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 0.35rem; }
.cm-item-thumb-placeholder { width: 48px; height: 48px; background: #f0f0f0; border-radius: 0.35rem; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.65rem; }
.credit-memo-options-body { padding: 1.25rem !important; }
.credit-memo-options-row { display: flex; flex-wrap: wrap; align-items: flex-start; gap: 1rem; }
.credit-memo-options-row .credit-memo-options-label { font-weight: 600; color: #303030; min-width: 10rem; padding-top: 0.35rem; }
.credit-memo-options-fields { flex: 1; min-width: 0; }
.credit-memo-options-divider { height: 1px; background: #e3e3e3; margin: 1rem 0; }
.credit-memo-options-amounts { display: grid; grid-template-columns: repeat(auto-fill, minmax(9rem, 1fr)); gap: 1rem; }
.credit-memo-options-field .form-control { width: 100%; }
.credit-memo-options-field .form-hint { font-size: 0.8rem; color: #6c757d; margin-top: 0.25rem; }
@media (max-width: 991px) { .cm-totals-sidebar { position: static; } }
</style>
@endpush

@section('content')
<div class="admin__data-grid-header mb-3" style="padding: 1rem 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.35rem;">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
        <a href="{{ route('orders.admin.credit-memos.index') }}" class="action-secondary" style="display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none;">
            <i class="bi bi-arrow-left"></i> {{ __('inventory::inventory.back') }}
        </a>
        @if($order)
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#creditMemoHelpModal" aria-label="{{ __('orders::orders.cm_help_btn') }}">
            <i class="bi bi-question-circle"></i> {{ __('orders::orders.cm_help_btn') }}
        </button>
        @endif
    </div>
</div>

@if($order)
{{-- Help modal (SR/EN) --}}
@php
    $helpSr = [
        'title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_title', [], 'sr'),
        'overview_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_overview_title', [], 'sr'),
        'overview_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_overview_body', [], 'sr'),
        'fields_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_fields_title', [], 'sr'),
        'fields_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_fields_body', [], 'sr'),
        'conditions_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_conditions_title', [], 'sr'),
        'conditions_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_conditions_body', [], 'sr'),
        'examples_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_examples_title', [], 'sr'),
        'examples_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_examples_body', [], 'sr'),
    ];
    $helpEn = [
        'title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_title', [], 'en'),
        'overview_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_overview_title', [], 'en'),
        'overview_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_overview_body', [], 'en'),
        'fields_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_fields_title', [], 'en'),
        'fields_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_fields_body', [], 'en'),
        'conditions_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_conditions_title', [], 'en'),
        'conditions_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_conditions_body', [], 'en'),
        'examples_title' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_examples_title', [], 'en'),
        'examples_body' => \Illuminate\Support\Facades\Lang::get('orders::orders.cm_help_examples_body', [], 'en'),
    ];
    $helpDefaultLang = in_array(app()->getLocale(), ['sr', 'sr_RS', 'sr_Latn']) ? 'sr' : 'en';
@endphp
<div class="modal fade" id="creditMemoHelpModal" tabindex="-1" aria-labelledby="creditMemoHelpModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header border-bottom d-flex align-items-center justify-content-between">
                <h5 class="modal-title" id="creditMemoHelpModalLabel">
                    <i class="bi bi-book me-2"></i>
                    <span class="help-modal-title-sr">{{ $helpSr['title'] }}</span>
                    <span class="help-modal-title-en d-none">{{ $helpEn['title'] }}</span>
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-primary help-lang-btn active" data-lang="sr">{{ __('orders::orders.cm_help_lang_sr') }}</button>
                        <button type="button" class="btn btn-outline-primary help-lang-btn" data-lang="en">{{ __('orders::orders.cm_help_lang_en') }}</button>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('orders::orders.close') }}"></button>
                </div>
            </div>
            <div class="modal-body p-0">
                <div class="accordion accordion-flush" id="creditMemoHelpAccordion">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#helpOverview" aria-expanded="true">
                                <span class="help-overview-title-sr">{{ $helpSr['overview_title'] }}</span>
                                <span class="help-overview-title-en d-none">{{ $helpEn['overview_title'] }}</span>
                            </button>
                        </h2>
                        <div id="helpOverview" class="accordion-collapse collapse show" data-bs-parent="#creditMemoHelpAccordion">
                            <div class="accordion-body">
                                <div class="help-overview-body-sr small">{!! $helpSr['overview_body'] !!}</div>
                                <div class="help-overview-body-en small d-none">{!! $helpEn['overview_body'] !!}</div>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpFields">
                                <span class="help-fields-title-sr">{{ $helpSr['fields_title'] }}</span>
                                <span class="help-fields-title-en d-none">{{ $helpEn['fields_title'] }}</span>
                            </button>
                        </h2>
                        <div id="helpFields" class="accordion-collapse collapse" data-bs-parent="#creditMemoHelpAccordion">
                            <div class="accordion-body">
                                <div class="help-fields-body-sr small">{!! $helpSr['fields_body'] !!}</div>
                                <div class="help-fields-body-en small d-none">{!! $helpEn['fields_body'] !!}</div>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpConditions">
                                <span class="help-conditions-title-sr">{{ $helpSr['conditions_title'] }}</span>
                                <span class="help-conditions-title-en d-none">{{ $helpEn['conditions_title'] }}</span>
                            </button>
                        </h2>
                        <div id="helpConditions" class="accordion-collapse collapse" data-bs-parent="#creditMemoHelpAccordion">
                            <div class="accordion-body">
                                <div class="help-conditions-body-sr small">{!! $helpSr['conditions_body'] !!}</div>
                                <div class="help-conditions-body-en small d-none">{!! $helpEn['conditions_body'] !!}</div>
                            </div>
                        </div>
                    </div>
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#helpExamples">
                                <span class="help-examples-title-sr">{{ $helpSr['examples_title'] }}</span>
                                <span class="help-examples-title-en d-none">{{ $helpEn['examples_title'] }}</span>
                            </button>
                        </h2>
                        <div id="helpExamples" class="accordion-collapse collapse" data-bs-parent="#creditMemoHelpAccordion">
                            <div class="accordion-body">
                                <div class="help-examples-body-sr small">{!! $helpSr['examples_body'] !!}</div>
                                <div class="help-examples-body-en small d-none">{!! $helpEn['examples_body'] !!}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
(function() {
    const defaultLang = '{{ $helpDefaultLang }}';
    const modal = document.getElementById('creditMemoHelpModal');
    if (modal) {
        modal.addEventListener('show.bs.modal', function() {
            document.querySelectorAll('.help-lang-btn').forEach(function(btn) {
                btn.classList.toggle('active', btn.dataset.lang === defaultLang);
            });
            switchHelpLang(defaultLang);
        });
    }
    document.querySelectorAll('.help-lang-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.help-lang-btn').forEach(function(b) { b.classList.remove('active'); });
            this.classList.add('active');
            switchHelpLang(this.dataset.lang);
        });
    });
    function switchHelpLang(lang) {
        const isSr = lang === 'sr';
        document.querySelectorAll('.help-modal-title-sr, .help-overview-title-sr, .help-fields-title-sr, .help-conditions-title-sr, .help-examples-title-sr').forEach(function(el) {
            el.classList.toggle('d-none', !isSr);
        });
        document.querySelectorAll('.help-modal-title-en, .help-overview-title-en, .help-fields-title-en, .help-conditions-title-en, .help-examples-title-en').forEach(function(el) {
            el.classList.toggle('d-none', isSr);
        });
        document.querySelectorAll('.help-overview-body-sr, .help-fields-body-sr, .help-conditions-body-sr, .help-examples-body-sr').forEach(function(el) {
            el.classList.toggle('d-none', !isSr);
        });
        document.querySelectorAll('.help-overview-body-en, .help-fields-body-en, .help-conditions-body-en, .help-examples-body-en').forEach(function(el) {
            el.classList.toggle('d-none', isSr);
        });
    }
})();
</script>
@endif

<form method="POST" action="{{ route('orders.admin.credit-memos.store') }}" id="credit-memo-create-form">
    @csrf
    <input type="hidden" name="order_id" value="{{ $order?->id }}">
    @if(isset($rma) && $rma)
    <input type="hidden" name="rma_return_id" value="{{ $rma->id }}">
    @endif

    @if($order)
    <div class="row">
        <div class="col-lg-8">
    {{-- Order selection & info (Magento-style) --}}
    <div class="card credit-memo-create-section">
        <div class="card-header">
            <i class="bi bi-info-circle"></i>
            {{ __('orders::orders.order_information') }}
        </div>
        <div class="card-body">
            @if(isset($rma) && $rma)
            <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
                <i class="bi bi-arrow-return-left"></i>
                <span>{{ __('rma::rma.creating_from_rma') }}: <strong>{{ $rma->number }}</strong></span>
            </div>
            @endif
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="cm-order-info-label">{{ __('orders::orders.order_number') }}</div>
                    <div class="cm-order-info-value">
                        <a href="{{ route('orders.admin.show', $order) }}">{{ $order->order_number }}</a>
                        <a href="{{ route('orders.admin.credit-memos.create') }}" class="btn btn-sm btn-outline-secondary ms-2">{{ __('rma::rma.change_order') }}</a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="cm-order-info-label">{{ __('orders::orders.placed_at') }}</div>
                    <div class="cm-order-info-value">{{ $order->placed_at?->format('d.m.Y H:i') ?? $order->created_at->format('d.m.Y H:i') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="cm-order-info-label">{{ __('admin.customers') }}</div>
                    <div class="cm-order-info-value">
                        @if($order->linkedCustomer)
                            <a href="{{ route('customers.admin.show', $order->linkedCustomer) }}">{{ $order->linkedCustomer->email }}</a>
                        @else
                            {{ is_array($order->customer) ? ($order->customer['email'] ?? '—') : '—' }}
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="cm-order-info-label">{{ __('orders::orders.order_total') }}</div>
                    <div class="cm-order-info-value">{{ number_format(($order->total ?? 0) / 100, 2, ',', '.') }} {{ $order->currency ?? 'RSD' }}</div>
                </div>
            </div>
            <input type="hidden" name="order_id" value="{{ $order->id }}">
        </div>
    </div>
    @php $orderHasIssuedInvoice = $order->invoices->where('status', \Modules\Orders\App\Models\Invoice::STATUS_ISSUED)->isNotEmpty(); @endphp
    @if(!$orderHasIssuedInvoice)
    <div class="alert alert-warning d-flex align-items-center mt-3" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <div>
            <strong>{{ __('orders::orders.credit_memo_requires_invoice') }}</strong>
            <div class="mt-2">
                <a href="{{ route('orders.admin.show', $order) }}#invoices" class="btn btn-sm btn-primary">{{ __('orders::orders.invoices') }}</a>
            </div>
        </div>
    </div>
    @else
    {{-- Return to stock & amounts --}}
    <div class="card credit-memo-create-section">
        <div class="card-header">
            <i class="bi bi-box-seam"></i>
            {{ __('orders::orders.return_to_stock') }} & {{ __('orders::orders.discount_total') }}
        </div>
        <div class="card-body credit-memo-options-body">
            <div class="credit-memo-options-row">
                <span class="credit-memo-options-label">{{ __('orders::orders.return_to_stock') }}</span>
                <div class="credit-memo-options-fields">
                    <div class="form-check form-switch credit-memo-options-switch">
                        <input type="hidden" name="return_to_stock" value="0">
                        <input type="checkbox" name="return_to_stock" id="return_to_stock" value="1" class="form-check-input" {{ old('return_to_stock', true) ? 'checked' : '' }}>
                        <label class="form-check-label fw-medium" for="return_to_stock">{{ __('orders::orders.yes') }} / {{ __('orders::orders.no') }}</label>
                    </div>
                    <div class="credit-memo-options-warehouse" id="warehouse-wrapper">
                        <label class="form-label" for="warehouse_id">{{ __('inventory::inventory.warehouse') }}</label>
                        <select name="warehouse_id" id="warehouse_id" class="form-select">
                            <option value="">{{ __('orders::orders.please_select') }}</option>
                            @foreach($warehouses ?? [] as $wh)
                                <option value="{{ $wh->id }}" {{ old('warehouse_id') == $wh->id ? 'selected' : '' }}>{{ $wh->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div class="credit-memo-options-divider"></div>
            <div class="credit-memo-options-row">
                <span class="credit-memo-options-label">{{ __('orders::orders.discount_total') }} / {{ __('orders::orders.shipping_refund') }}</span>
                <div class="credit-memo-options-fields credit-memo-options-amounts">
                    <div class="credit-memo-options-field">
                        <label class="form-label" for="discount_total">{{ __('orders::orders.discount_total') }}</label>
                        <input type="number" name="discount_total" id="discount_total" class="form-control amount-input" min="0" step="0.01" value="{{ old('discount_total', '0') }}" placeholder="0">
                        <small class="form-hint">{{ __('orders::orders.amount_in_currency', ['currency' => $order->currency ?? 'RSD']) }}</small>
                    </div>
                    <div class="credit-memo-options-field">
                        <label class="form-label" for="shipping_refund">{{ __('orders::orders.shipping_refund') }}</label>
                        <input type="number" name="shipping_refund" id="shipping_refund" class="form-control amount-input" min="0" step="0.01" value="{{ old('shipping_refund', '0') }}" placeholder="0">
                        @php $maxShippingRefund = max(0, (int)($order->shipping_cost ?? 0) - (int)$order->creditMemos()->where('status', \Modules\Orders\App\Models\CreditMemo::STATUS_ISSUED)->sum('shipping_refund')); @endphp
                        <small class="form-hint">{{ __('orders::orders.amount_in_currency', ['currency' => $order->currency ?? 'RSD']) }}. Max: {{ number_format($maxShippingRefund / 100, 2, ',', '.') }}</small>
                    </div>
                    <div class="credit-memo-options-field">
                        <label class="form-label" for="adjustment_refund">{{ __('orders::orders.adjustment_refund') }}</label>
                        <input type="number" name="adjustment_refund" id="adjustment_refund" class="form-control amount-input" min="0" step="0.01" value="{{ old('adjustment_refund', '0') }}" placeholder="0">
                        <small class="form-hint">{{ __('orders::orders.amount_in_currency', ['currency' => $order->currency ?? 'RSD']) }}</small>
                    </div>
                    <div class="credit-memo-options-field">
                        <label class="form-label" for="adjustment_fee">{{ __('orders::orders.adjustment_fee') }}</label>
                        <input type="number" name="adjustment_fee" id="adjustment_fee" class="form-control amount-input" min="0" step="0.01" value="{{ old('adjustment_fee', '0') }}" placeholder="0">
                        <small class="form-hint">{{ __('orders::orders.amount_in_currency', ['currency' => $order->currency ?? 'RSD']) }}</small>
                    </div>
                </div>
            </div>
            <div class="credit-memo-options-divider"></div>
            <div class="credit-memo-options-row">
                <span class="credit-memo-options-label">{{ __('orders::orders.refund_method') }}</span>
                <div class="credit-memo-options-fields">
                    <select name="refund_method" id="refund_method" class="form-select" style="max-width: 16rem;">
                        <option value="">{{ __('orders::orders.please_select') }}</option>
                        <option value="online" {{ old('refund_method') === 'online' ? 'selected' : '' }}>{{ __('orders::orders.refund_method_online') }}</option>
                        <option value="offline" {{ old('refund_method', 'offline') === 'offline' ? 'selected' : '' }}>{{ __('orders::orders.refund_method_offline') }}</option>
                        <option value="store_credit" {{ old('refund_method') === 'store_credit' ? 'selected' : '' }}>{{ __('orders::orders.refund_method_store_credit') }}</option>
                    </select>
                </div>
            </div>
            <div class="credit-memo-options-divider"></div>
            <div class="credit-memo-options-row">
                <span class="credit-memo-options-label">{{ __('orders::orders.credit_memo_comment') }}</span>
                <div class="credit-memo-options-fields" style="flex: 1; min-width: 16rem;">
                    <textarea name="comment" id="comment" class="form-control" rows="2" placeholder="{{ __('orders::orders.credit_memo_comment_placeholder') }}">{{ old('comment') }}</textarea>
                </div>
            </div>
            <div class="credit-memo-options-divider"></div>
            <div class="credit-memo-options-row">
                <span class="credit-memo-options-label">{{ __('orders::orders.send_refund_email') }}</span>
                <div class="credit-memo-options-fields">
                    <div class="form-check form-switch">
                        <input type="hidden" name="send_email" value="0">
                        <input type="checkbox" name="send_email" id="send_email" value="1" class="form-check-input" {{ old('send_email', false) ? 'checked' : '' }}>
                        <label class="form-check-label" for="send_email">{{ __('orders::orders.yes') }}</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Items --}}
    <div class="card credit-memo-create-section {{ $errors->has('items') ? 'border-danger' : '' }}">
        <div class="card-header d-flex align-items-center flex-wrap gap-2">
            <i class="bi bi-list-ul"></i>
            <span>{{ __('orders::orders.items') }}</span>
            <span class="text-muted small fw-normal">({{ __('orders::orders.max_refundable') }}: <span id="max-hint">qty_invoiced − qty_credited</span>)</span>
            @if($errors->has('items'))
            <span class="text-danger small fw-semibold ms-2">↑ {{ __('orders::orders.select_at_least_one_item_hint') }}</span>
            @endif
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle mb-0" id="credit-memo-items-table">
                    <thead class="table-light">
                        <tr>
                            <th style="width:56px" class="text-center p-2"></th>
                            <th class="text-start">{{ __('orders::orders.product') }}</th>
                            <th>SKU</th>
                            <th class="text-end" style="width:90px">{{ __('orders::orders.price') }}</th>
                            <th class="text-center" style="width:70px">{{ __('orders::orders.qty_invoiced') }}</th>
                            <th class="text-center" style="width:70px">{{ __('orders::orders.qty') }} shipped</th>
                            <th class="text-center" style="width:70px">{{ __('orders::orders.qty_credited') }}</th>
                            <th class="text-center" style="width:70px">{{ __('orders::orders.max_refundable') }}</th>
                            <th class="text-center" style="width:100px">{{ __('orders::orders.qty_to_credit') }} <span class="text-danger" title="{{ __('orders::orders.select_at_least_one_item') }}">*</span></th>
                            <th class="text-end" style="width:100px">{{ __('orders::orders.subtotal') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($order->items as $item)
                        @php
                            $qtyInvoiced = $item->qty_invoiced ?? 0;
                            $qtyCredited = $item->qty_credited ?? 0;
                            $qtyShipped = $item->qty_shipped ?? 0;
                            $baseMax = max(0, $qtyInvoiced - $qtyCredited);
                            $maxReturn = $baseMax > 0 ? min($baseMax, $qtyShipped) : 0;
                            $maxCredit = $baseMax;
                            $priceMinor = (int)($item->price ?? 0);
                        @endphp
                        @if($baseMax > 0)
                        @php
                            $useReturn = old('return_to_stock', true);
                            $initialMax = $useReturn ? $maxReturn : $maxCredit;
                            $defaultQty = 0;
                            if (isset($rma) && $rma) {
                                $rmaItem = $rma->items->firstWhere('order_item_id', $item->id);
                                $defaultQty = $rmaItem ? (int) $rmaItem->qty_received : 0;
                                $defaultQty = min($defaultQty, $initialMax);
                            }
                            $imgUrl = $item->product?->getImageUrl();
                            $currency = $order->currency ?? 'RSD';
                            @endphp
                        <tr class="cm-item-row" data-price-minor="{{ $priceMinor }}" data-currency="{{ $currency }}">
                            <td class="text-center p-2">
                                @if($imgUrl)
                                    <img src="{{ $imgUrl }}" alt="" class="cm-item-thumb">
                                @else
                                    <div class="cm-item-thumb-placeholder">{{ __('catalog::catalog.no_image', [], '—') }}</div>
                                @endif
                            </td>
                            <td class="fw-medium">{{ $item->product_name }}</td>
                            <td class="text-muted small">{{ $item->product_sku }}</td>
                            <td class="text-end">{{ number_format($priceMinor / 100, 2, ',', '.') }}</td>
                            <td class="text-center">{{ $qtyInvoiced }}</td>
                            <td class="text-center">{{ $qtyShipped }}</td>
                            <td class="text-center">{{ $qtyCredited }}</td>
                            <td class="text-center max-cell fw-semibold" data-max-return="{{ $maxReturn }}" data-max-credit="{{ $maxCredit }}">{{ $initialMax }}</td>
                            <td class="text-center">
                                <input type="number" name="items[{{ $item->id }}]" class="form-control form-control-sm item-qty text-center mx-auto {{ $errors->has('items') ? 'is-invalid' : '' }}" min="0" max="{{ $initialMax }}" value="{{ old('items.'.$item->id, $defaultQty) }}" data-item-id="{{ $item->id }}" data-price-minor="{{ $priceMinor }}" style="width: 70px;">
                            </td>
                            <td class="text-end cm-line-subtotal fw-medium" data-currency="{{ $currency }}">0</td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @php $hasRefundable = $order->items->contains(fn($i) => (($i->qty_invoiced ?? 0) - ($i->qty_credited ?? 0)) > 0); @endphp
    @if($hasRefundable)
    <div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.35rem;">
        <div class="d-flex align-items-center">
            <button type="submit" class="action-default primary" style="display: inline-flex; align-items: center; gap: 0.5rem;">
                <i class="bi bi-plus-lg"></i> {{ __('orders::orders.create_credit_memo') }}
            </button>
            <a href="{{ route('orders.admin.credit-memos.index') }}" class="btn btn-outline-secondary ms-2">{{ __('orders::orders.cancel') }}</a>
        </div>
    </div>
    @else
    <div class="alert alert-info mb-0">
        <i class="bi bi-info-circle me-2"></i>
        {{ __('orders::orders.no_items') }} {{ __('orders::orders.max_refundable') }}.
    </div>
    @endif
    @endif
        </div>
        {{-- Refund Totals Sidebar (Magento-style) --}}
        <div class="col-lg-4">
            <div class="cm-totals-sidebar">
                <div class="cm-totals-box card mb-3">
                    <div class="card-header"><i class="bi bi-calculator me-2"></i> {{ __('orders::orders.refund_totals') }}</div>
                    <div class="card-body">
                        <div class="cm-totals-row">
                            <span>{{ __('orders::orders.subtotal') }}</span>
                            <span id="cm-live-subtotal">0</span>
                        </div>
                        <div class="cm-totals-row">
                            <span>{{ __('orders::orders.discount_total') }}</span>
                            <span id="cm-live-discount">0</span>
                        </div>
                        <div class="cm-totals-row">
                            <span>{{ __('orders::orders.shipping_refund') }}</span>
                            <span id="cm-live-shipping">0</span>
                        </div>
                        <div class="cm-totals-row">
                            <span>{{ __('orders::orders.adjustment_refund') }}</span>
                            <span id="cm-live-adj-refund">0</span>
                        </div>
                        <div class="cm-totals-row">
                            <span>{{ __('orders::orders.adjustment_fee') }}</span>
                            <span id="cm-live-adj-fee">0</span>
                        </div>
                        <div class="cm-totals-row grand">
                            <span>{{ __('orders::orders.grand_total') }}</span>
                            <span id="cm-live-grand">{{ number_format(0, 2, ',', '.') }} {{ $order->currency ?? 'RSD' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @else
    <div class="card credit-memo-create-section">
        <div class="card-header"><i class="bi bi-cart-check"></i> {{ __('orders::orders.order') }}</div>
        <div class="card-body">
            <label class="form-label">{{ __('orders::orders.please_select') }} {{ __('orders::orders.order') }}</label>
            <select name="order_id" class="form-select" required style="max-width: 28rem;" onchange="window.location.href='{{ route('orders.admin.credit-memos.create') }}?order_id=' + this.value">
                <option value="">{{ __('orders::orders.please_select') }}</option>
                @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (request('order_id') == $o->id) ? 'selected' : '' }}>{{ $o->order_number }} — {{ $o->placed_at?->format('d.m.Y') ?? $o->created_at->format('d.m.Y') }}</option>
                @endforeach
            </select>
        </div>
    </div>
    <p class="text-muted mt-2">{{ __('orders::orders.please_select') }} {{ __('orders::orders.order') }}.</p>
    @endif
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const returnToStock = document.getElementById('return_to_stock');
    const warehouseWrapper = document.getElementById('warehouse-wrapper');
    const maxHint = document.getElementById('max-hint');
    const currency = '{{ isset($order) && $order ? ($order->currency ?? "RSD") : "RSD" }}';

    function formatMoney(amount) {
        return new Intl.NumberFormat('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(amount);
    }

    function updateLineSubtotals() {
        document.querySelectorAll('.cm-item-row').forEach(function(row) {
            const input = row.querySelector('.item-qty');
            const priceMinor = parseInt(row.dataset.priceMinor || 0, 10);
            const qty = parseInt(input && input.value ? input.value : 0, 10);
            const lineTotal = (priceMinor / 100) * qty;
            const subtotalEl = row.querySelector('.cm-line-subtotal');
            if (subtotalEl) subtotalEl.textContent = formatMoney(lineTotal);
        });
    }

    function updateRefundTotals() {
        let subtotal = 0;
        document.querySelectorAll('.cm-item-row').forEach(function(row) {
            const input = row.querySelector('.item-qty');
            const priceMinor = parseInt(row.dataset.priceMinor || 0, 10);
            const qty = parseInt(input && input.value ? input.value : 0, 10);
            subtotal += (priceMinor / 100) * qty;
        });
        const discount = parseFloat(document.getElementById('discount_total')?.value || 0) || 0;
        const shipping = parseFloat(document.getElementById('shipping_refund')?.value || 0) || 0;
        const adjRefund = parseFloat(document.getElementById('adjustment_refund')?.value || 0) || 0;
        const adjFee = parseFloat(document.getElementById('adjustment_fee')?.value || 0) || 0;
        const grand = Math.max(0, subtotal - discount + shipping + adjRefund - adjFee);

        const el = function(id) { return document.getElementById(id); };
        if (el('cm-live-subtotal')) el('cm-live-subtotal').textContent = formatMoney(subtotal);
        if (el('cm-live-discount')) el('cm-live-discount').textContent = formatMoney(discount);
        if (el('cm-live-shipping')) el('cm-live-shipping').textContent = formatMoney(shipping);
        if (el('cm-live-adj-refund')) el('cm-live-adj-refund').textContent = formatMoney(adjRefund);
        if (el('cm-live-adj-fee')) el('cm-live-adj-fee').textContent = formatMoney(adjFee);
        if (el('cm-live-grand')) el('cm-live-grand').textContent = formatMoney(grand) + ' ' + currency;
    }

    function toggleWarehouse() {
        const show = returnToStock && returnToStock.checked;
        if (warehouseWrapper) warehouseWrapper.style.display = show ? 'block' : 'none';
        if (warehouseWrapper && warehouseWrapper.querySelector('select')) {
            warehouseWrapper.querySelector('select').required = show;
        }
        if (maxHint) maxHint.textContent = show ? 'min(qty_invoiced − qty_credited, qty_shipped)' : 'qty_invoiced − qty_credited';

        document.querySelectorAll('.max-cell').forEach(function(cell) {
            const maxReturn = parseInt(cell.dataset.maxReturn || 0, 10);
            const maxCredit = parseInt(cell.dataset.maxCredit || 0, 10);
            const max = show ? maxReturn : maxCredit;
            cell.textContent = max;
            const row = cell.closest('tr');
            const input = row ? row.querySelector('.item-qty') : null;
            if (input) {
                input.max = max;
                if (parseInt(input.value, 10) > max) input.value = max;
            }
        });
        updateLineSubtotals();
        updateRefundTotals();
    }

    if (returnToStock) {
        returnToStock.addEventListener('change', toggleWarehouse);
        toggleWarehouse();
    }

    document.querySelectorAll('.item-qty').forEach(function(inp) {
        inp.addEventListener('input', function() { updateLineSubtotals(); updateRefundTotals(); });
        inp.addEventListener('change', function() { updateLineSubtotals(); updateRefundTotals(); });
    });
    ['discount_total','shipping_refund','adjustment_refund','adjustment_fee'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', updateRefundTotals);
    });

    if (document.querySelector('.cm-item-row')) {
        updateLineSubtotals();
        updateRefundTotals();
    }
});
</script>
@endpush
@endsection
