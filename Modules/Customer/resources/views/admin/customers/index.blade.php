@extends('layouts.app')

@section('page-title', __('admin.customers'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('admin.customers'),
    'breadcrumbs' => [
        ['label' => __('admin.sales'), 'url' => route('orders.admin.index')],
        ['label' => __('admin.customers'), 'url' => null],
    ],
])
@endsection

@push('styles')
<style>
#customers-filters-container {
    max-height: 0;
    overflow: hidden;
    opacity: 0;
    transform: translateY(-10px);
    transition: max-height 0.4s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.4s, transform 0.4s;
    pointer-events: none;
    visibility: hidden;
}
#customers-filters-container.show {
    max-height: 2000px;
    opacity: 1;
    transform: translateY(0);
    pointer-events: auto;
    overflow: visible;
    visibility: visible;
}
.admin__form-field-legend { font-size: 1.1rem; font-weight: 600; color: #303030; margin-bottom: 0.5rem; display: block; }
.admin__data-grid-filters-footer {
    display: flex;
    justify-content: flex-end;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 1.5rem;
    border-top: 1px solid #e3e3e3;
}
.action-tertiary {
    padding: 0.5rem 1.2rem;
    font-size: 1.1rem;
    border-radius: 0.3rem;
    cursor: pointer;
    background: transparent;
    border: 1px solid #adadad;
    color: #514943;
}
.action-tertiary:hover { background: #f5f5f5; }
</style>
@endpush

@section('content')
@php $filters = $filters ?? []; @endphp

<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            @can('customers.manage')
            <a href="{{ route('customers.admin.create') }}" class="action-default primary">
                <span>{{ __('admin.add') }} {{ __('admin.customers') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

{{-- Search Row with Filters Button --}}
<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
        <form method="GET" action="{{ route('customers.admin.index') }}" style="display: flex; gap: 0.5rem; align-items: center; flex: 1;">
            <label class="data-grid-search-label" style="font-size: 1.1rem; color: #303030;">{{ __('customer::customer.search_by_keyword') }}</label>
            <input type="text" name="name" class="admin__control-text" value="{{ $filters['name'] ?? '' }}" placeholder="{{ __('customer::customer.search_by_keyword') }}" style="width: 20rem; padding: 0.5rem 0.8rem; font-size: 1.1rem;">
            <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 15 }}">
            <button type="submit" class="action-submit" style="padding: 0.5rem 1rem; font-size: 1.1rem; background: #fff; border: 1px solid #adadad; color: #303030; border-radius: 0.3rem; cursor: pointer;" title="Search">
                <svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04 0.062.078 0.098 0.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z" fill="currentColor"/></svg>
            </button>
        </form>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <a href="{{ route('customers.admin.index') }}" class="action-default" style="background: #f5f5f5; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; text-decoration: none;">Reset</a>
            <button type="button" id="customers-filters-toggle-btn" onclick="toggleCustomerFilters()" class="action-default" style="background: #eb5202; border: 1px solid #eb5202; color: #fff; padding: 0.5rem 1rem; font-size: 1.1rem; border-radius: 0.3rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1.5 3.5a.5.5 0 0 1 .5-.5h12a.5.5 0 0 1 0 1H2a.5.5 0 0 1-.5-.5zM3 7.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm2 4a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5z" fill="currentColor"/></svg>
                <span>{{ __('customer::customer.filters') }}</span>
                <span style="display: inline-block; transition: transform 0.2s;" id="customers-filters-arrow">▼</span>
            </button>
            <span class="admin__control-support-text" style="font-size: 1.1rem;">{{ $customers->total() }} {{ __('catalog::catalog.records_found') }}</span>
        </div>
    </div>
</div>

{{-- Advanced Filters Panel --}}
<div id="customers-filters-container" class="admin__data-grid-header" style="padding: 0; margin: 0 0 1rem 0; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="padding: 2rem; margin: 0;">
        <fieldset class="admin__fieldset">
            <legend class="admin__filters-legend">{{ __('customer::customer.advanced_filter') }}</legend>
            <form method="GET" action="{{ route('customers.admin.index') }}" id="customers-advanced-filters-form">
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                    {{-- Row 1: ID, Customer Since, Date of Birth, Name --}}
                    <fieldset class="admin__form-field" style="margin: 0;">
                        <legend class="admin__form-field-legend">ID</legend>
                        <div style="display: flex; gap: 0.5rem;">
                            <div style="flex: 1;">
                                <label style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                <input class="admin__control-text" type="number" name="id_from" value="{{ $filters['id_from'] ?? '' }}" style="width: 100%;">
                            </div>
                            <div style="flex: 1;">
                                <label style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                <input class="admin__control-text" type="number" name="id_to" value="{{ $filters['id_to'] ?? '' }}" style="width: 100%;">
                            </div>
                        </div>
                    </fieldset>
                    <fieldset class="admin__form-field" style="margin: 0;">
                        <legend class="admin__form-field-legend">{{ __('customer::customer.customer_since') }}</legend>
                        <div style="display: flex; gap: 0.5rem;">
                            <div style="flex: 1;">
                                <label style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                <input class="admin__control-text" type="date" name="customer_since_from" value="{{ $filters['customer_since_from'] ?? '' }}" style="width: 100%;">
                            </div>
                            <div style="flex: 1;">
                                <label style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                <input class="admin__control-text" type="date" name="customer_since_to" value="{{ $filters['customer_since_to'] ?? '' }}" style="width: 100%;">
                            </div>
                        </div>
                    </fieldset>
                    <fieldset class="admin__form-field" style="margin: 0;">
                        <legend class="admin__form-field-legend">{{ __('customer::customer.date_of_birth') }}</legend>
                        <div style="display: flex; gap: 0.5rem;">
                            <div style="flex: 1;">
                                <label style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                <input class="admin__control-text" type="date" name="date_of_birth_from" value="{{ $filters['date_of_birth_from'] ?? '' }}" style="width: 100%;">
                            </div>
                            <div style="flex: 1;">
                                <label style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                <input class="admin__control-text" type="date" name="date_of_birth_to" value="{{ $filters['date_of_birth_to'] ?? '' }}" style="width: 100%;">
                            </div>
                        </div>
                    </fieldset>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.name') }}</label>
                        <input class="admin__control-text" type="text" name="name" value="{{ $filters['name'] ?? '' }}" style="width: 100%;">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                    {{-- Row 2: Email, Group, Phone, ZIP --}}
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.email') }}</label>
                        <input class="admin__control-text" type="text" name="email" value="{{ $filters['email'] ?? '' }}" style="width: 100%;">
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.group') }}</label>
                        <select class="admin__control-select form-select" name="customer_group_id" id="filter-customer-group-id" style="width: 100%;" data-control="select2" data-placeholder=" " data-allow-clear="true" data-dropdown-parent="body">
                            <option value=""> </option>
                            @foreach($customerGroups ?? [] as $g)
                                <option value="{{ $g->id }}" {{ (string)($filters['customer_group_id'] ?? '') === (string)$g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.phone') }}</label>
                        <input class="admin__control-text" type="text" name="phone" value="{{ $filters['phone'] ?? '' }}" style="width: 100%;">
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.zip') }}</label>
                        <input class="admin__control-text" type="text" name="zip" value="{{ $filters['zip'] ?? '' }}" style="width: 100%;">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                    {{-- Row 3: Country, State/Province, Web Site, Tax VAT Number --}}
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.country') }}</label>
                        <select class="admin__control-select form-select" name="country" id="filter-country-id" style="width: 100%;" data-control="select2" data-placeholder=" " data-allow-clear="true" data-dropdown-parent="body">
                            <option value=""> </option>
                            @foreach($countries ?? [] as $c)
                                <option value="{{ $c->code }}" {{ (string)($filters['country'] ?? '') === (string)$c->code ? 'selected' : '' }}>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.state') }}</label>
                        <input class="admin__control-text" type="text" name="state" value="{{ $filters['state'] ?? '' }}" style="width: 100%;">
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.website') }}</label>
                        <select class="admin__control-select" name="website" style="width: 100%;">
                            <option value=""> </option>
                            <option value="1" {{ ($filters['website'] ?? '') === '1' ? 'selected' : '' }}>Yes</option>
                            <option value="0" {{ ($filters['website'] ?? '') === '0' ? 'selected' : '' }}>No</option>
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.tax_vat_number') }}</label>
                        <input class="admin__control-text" type="text" name="tax_id" value="{{ $filters['tax_id'] ?? '' }}" style="width: 100%;">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                    {{-- Row 4: Gender, Store, Status, Per page --}}
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.gender') }}</label>
                        <select class="admin__control-select" name="gender" style="width: 100%;">
                            <option value=""> </option>
                            <option value="male" {{ ($filters['gender'] ?? '') === 'male' ? 'selected' : '' }}>Male</option>
                            <option value="female" {{ ($filters['gender'] ?? '') === 'female' ? 'selected' : '' }}>Female</option>
                            <option value="other" {{ ($filters['gender'] ?? '') === 'other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.account_created_in') }}</label>
                        <select class="admin__control-select form-select" name="store_id" id="filter-store-id" style="width: 100%;" data-control="select2" data-placeholder=" " data-allow-clear="true" data-dropdown-parent="body">
                            <option value=""> </option>
                            @foreach($stores ?? [] as $s)
                                <option value="{{ $s->id }}" {{ (string)($filters['store_id'] ?? '') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('customer::customer.status') }}</label>
                        <select class="admin__control-select" name="status" style="width: 100%;">
                            <option value=""> </option>
                            <option value="active" {{ ($filters['status'] ?? '') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ ($filters['status'] ?? '') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="blocked" {{ ($filters['status'] ?? '') === 'blocked' ? 'selected' : '' }}>Blocked</option>
                        </select>
                    </div>
                    <div class="admin__form-field" style="margin: 0;">
                        <label class="admin__form-field-legend">{{ __('catalog::catalog.per_page') }}</label>
                        <select class="admin__control-select" name="per_page" style="width: 100%;">
                            @foreach([10, 15, 25, 50] as $n)
                                <option value="{{ $n }}" {{ ($filters['per_page'] ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="admin__data-grid-filters-footer">
                    <button type="button" class="action-tertiary" onclick="toggleCustomerFilters()">Cancel</button>
                    <button type="submit" class="action-secondary">{{ __('customer::customer.apply_filters') }}</button>
                </div>
            </form>
        </fieldset>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="admin__data-grid" style="overflow-x: auto;">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th class="admin__data-grid-checkbox-cell"><input type="checkbox" class="admin__control-checkbox" id="select-all-customers" title="Select All"></th>
                    <th>ID</th>
                    <th>{{ __('customer::customer.name') }}</th>
                    <th>{{ __('customer::customer.email') }}</th>
                    <th>{{ __('customer::customer.group') }}</th>
                    <th>{{ __('customer::customer.phone') }}</th>
                    <th>{{ __('customer::customer.zip') }}</th>
                    <th>{{ __('customer::customer.country') }}</th>
                    <th>{{ __('customer::customer.state') }}</th>
                    <th>{{ __('customer::customer.customer_since') }}</th>
                    <th>{{ __('customer::customer.website') }}</th>
                    <th>{{ __('customer::customer.confirmed_email') }}</th>
                    <th>{{ __('customer::customer.account_created_in') }}</th>
                    <th>{{ __('customer::customer.date_of_birth') }}</th>
                    <th>{{ __('customer::customer.gender') }}</th>
                    <th class="admin__data-grid-actions-cell">{{ __('reviews::reviews.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($customers as $c)
                <tr>
                    <td class="admin__data-grid-checkbox-cell"><input type="checkbox" class="admin__control-checkbox customer-row-checkbox" name="ids[]" value="{{ $c->id }}"></td>
                    <td>{{ $c->id }}</td>
                    <td><a href="{{ route('customers.admin.show', $c) }}">{{ $c->getFullName() ?: '—' }}</a></td>
                    <td><a href="{{ route('customers.admin.show', $c) }}">{{ $c->email }}</a></td>
                    <td>{{ $c->customerGroup?->name ?? '—' }}</td>
                    <td>{{ $c->phone ?? '—' }}</td>
                    <td>{{ $c->zip ?? '—' }}</td>
                    <td>{{ $c->countryRelation?->name ?? $c->country ?? '—' }}</td>
                    <td>{{ $c->state ?? '—' }}</td>
                    <td>{{ $c->created_at?->format('M j, Y') ?? '—' }}</td>
                    <td>@if($c->website)<a href="{{ $c->website }}" target="_blank" rel="noopener">{{ Str::limit($c->website, 25) }}</a>@else—@endif</td>
                    <td>{{ $c->email_verified_at ? __('customer::customer.yes') : __('customer::customer.no') }}</td>
                    <td>{{ $c->store?->name ?? '—' }}</td>
                    <td>{{ $c->date_of_birth?->format('M j, Y') ?? '—' }}</td>
                    <td>{{ $c->gender ? ucfirst($c->gender) : '—' }}</td>
                    <td class="admin__data-grid-actions-cell">
                        <a href="{{ route('customers.admin.show', $c) }}" class="btn btn-sm btn-light-primary">View</a>
                        @can('customers.manage')
                        <a href="{{ route('customers.admin.edit', $c) }}" class="btn btn-sm btn-light">Edit</a>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="16" style="text-align: center; padding: 3rem; color: #666;">{{ __('admin.search_no_results') }}</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($customers->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ $customers->firstItem() ?? 0 }} {{ __('catalog::catalog.of') }} {{ $customers->total() }}</span>
        <div class="admin__data-grid-pager">
            @if($customers->onFirstPage())
                <span class="action-previous" style="opacity: 0.5; cursor: not-allowed;">Previous</span>
            @else
                <a href="{{ $customers->previousPageUrl() }}" class="action-previous">Previous</a>
            @endif
            <span class="admin__control-support-text">{{ $customers->currentPage() }} / {{ $customers->lastPage() }}</span>
            @if($customers->hasMorePages())
                <a href="{{ $customers->nextPageUrl() }}" class="action-next">Next</a>
            @else
                <span class="action-next" style="opacity: 0.5; cursor: not-allowed;">Next</span>
            @endif
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
document.getElementById('select-all-customers')?.addEventListener('change', function() {
    document.querySelectorAll('.customer-row-checkbox').forEach(cb => cb.checked = this.checked);
});
function toggleCustomerFilters() {
    const c = document.getElementById('customers-filters-container');
    const btn = document.getElementById('customers-filters-toggle-btn');
    const arrow = document.getElementById('customers-filters-arrow');
    if (!c || !btn) return;
    if (c.classList.contains('show')) {
        c.classList.remove('show');
        btn.style.background = '#eb5202';
        if (arrow) arrow.style.transform = 'rotate(0deg)';
    } else {
        c.classList.add('show');
        btn.style.background = '#d04a02';
        if (arrow) arrow.style.transform = 'rotate(180deg)';
    }
}
@if(request()->hasAny(['id_from','id_to','customer_since_from','customer_since_to','date_of_birth_from','date_of_birth_to','email','customer_group_id','phone','zip','country','state','website','tax_id','gender']))
document.addEventListener('DOMContentLoaded', function() { toggleCustomerFilters(); });
@endif
</script>
@endpush
@endsection
