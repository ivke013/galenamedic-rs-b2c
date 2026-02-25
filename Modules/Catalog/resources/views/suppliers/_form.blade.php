@php
    $supplierName = $supplier->name ?? '';
    $supplierCode = $supplier->code ?? '';
    $supplierBaseUrl = $supplier->base_url ?? '';
    $supplierNotes = $supplier->notes ?? '';
@endphp

<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.general') }}</h3>
    </div>
    <div class="card-body pt-0">
        <div class="mb-5">
            <label class="form-label required">{{ __('catalog::catalog.supplier_name') }}</label>
            <input type="text" class="form-control" name="name" id="supplier-name" value="{{ old('name', $supplierName) }}" required maxlength="255">
            @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-5">
            <label class="form-label">{{ __('catalog::catalog.supplier_code') }}</label>
            <input type="text" class="form-control" name="code" id="supplier-code" value="{{ old('code', $supplierCode) }}" maxlength="50" placeholder="{{ __('catalog::catalog.supplier_code_hint') }}">
            @error('code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-5">
            <label class="form-label">{{ __('catalog::catalog.supplier_base_url') }}</label>
            <input type="url" class="form-control" name="base_url" id="supplier-base-url" value="{{ old('base_url', $supplierBaseUrl) }}" maxlength="500" placeholder="https://">
            @error('base_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-0">
            <label class="form-label">{{ __('catalog::catalog.supplier_notes') }}</label>
            <textarea class="form-control" name="notes" id="supplier-notes" rows="4">{{ old('notes', $supplierNotes) }}</textarea>
            @error('notes')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
    </div>
</div>
