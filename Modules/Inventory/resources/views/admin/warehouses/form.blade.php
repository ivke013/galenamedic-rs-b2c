@extends('layouts.app')

@section('page-title', $warehouse ? __('inventory::inventory.edit') : __('inventory::inventory.create'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => $warehouse ? __('inventory::inventory.edit') . ' ' . $warehouse->name : __('inventory::inventory.create') . ' ' . __('inventory::inventory.warehouse'),
    'breadcrumbs' => [
        ['label' => __('inventory::inventory.inventory'), 'url' => route('inventory.admin.stock.index')],
        ['label' => __('inventory::inventory.warehouses'), 'url' => route('inventory.admin.warehouses.index')],
        ['label' => $warehouse ? $warehouse->name : __('inventory::inventory.create'), 'url' => null],
    ],
])
@endsection

@section('content')
<form action="{{ $warehouse ? route('inventory.admin.warehouses.update', $warehouse) : route('inventory.admin.warehouses.store') }}" method="POST" class="admin__data-grid-header" style="padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3;">
    @csrf
    @if($warehouse) @method('PUT') @endif

    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('inventory::inventory.store') }} *</label>
        <select name="store_id" class="admin__control-select" required>
            @foreach($stores as $s)
                <option value="{{ $s->id }}" {{ old('store_id', $warehouse?->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('inventory::inventory.code') }} *</label>
        <input type="text" name="code" class="admin__control-text" value="{{ old('code', $warehouse?->code) }}" required maxlength="50">
    </div>
    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('inventory::inventory.name') }} *</label>
        <input type="text" name="name" class="admin__control-text" value="{{ old('name', $warehouse?->name) }}" required>
    </div>
    <div class="admin__form-field mb-3">
        <label class="admin__form-field-label">{{ __('inventory::inventory.address') }}</label>
        <textarea name="address" class="admin__control-text" rows="2">{{ old('address', $warehouse?->address) }}</textarea>
    </div>
    <div class="admin__form-field mb-3">
        <label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $warehouse?->is_active ?? true) ? 'checked' : '' }}> {{ __('inventory::inventory.is_active') }}</label>
    </div>
    <div class="admin__form-field mb-3">
        <label><input type="checkbox" name="default_for_store" value="1" {{ old('default_for_store', $warehouse?->default_for_store) ? 'checked' : '' }}> {{ __('inventory::inventory.default_for_store') }}</label>
    </div>
    <div class="mt-3">
        <button type="submit" class="action-default primary">Save</button>
        <a href="{{ route('inventory.admin.warehouses.index') }}" class="action-secondary ms-2">Cancel</a>
    </div>
</form>
@endsection
