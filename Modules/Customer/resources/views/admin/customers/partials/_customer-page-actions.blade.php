{{-- Customer form page actions bar – aligned with product page actions --}}
@php $isEdit = $isEdit ?? false; @endphp
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ $isEdit ? route('customers.admin.show', $customer ?? null) : route('customers.admin.index') }}'">
                <span>{{ __('admin.back') }}</span>
            </button>
            <button type="submit" form="customer-form" class="action-default primary">
                <span>{{ __('catalog::catalog.save') }}</span>
            </button>
        </div>
    </div>
</div>
