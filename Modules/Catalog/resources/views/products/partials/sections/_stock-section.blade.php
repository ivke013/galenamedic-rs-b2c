@php
    $product = $product ?? null;
    $type = $type ?? 'simple';
    $showStock = in_array($type, ['simple', 'configurable', 'bundle'], true);
    $minQty = old('min_qty', $product?->min_qty ?? 0);
    $maxQty = old('max_qty', $product?->max_qty ?? 0);
@endphp
@if($showStock)
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#stockSection" aria-expanded="false" aria-controls="stockSection">
            <span class="accordion-title">{{ __('inventory::inventory.stock') }}</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="stockSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="form-group row mb-3">
                    <label for="min_qty" class="col-3 col-form-label">{{ __('inventory::inventory.min_qty') }}</label>
                    <div class="col-4">
                        <input type="number" min="0" step="1" class="form-control" id="min_qty" name="min_qty" value="{{ $minQty }}" placeholder="0">
                        <small class="text-muted">Low stock alert when on_hand &le; this value</small>
                    </div>
                </div>
                <div class="form-group row">
                    <label for="max_qty" class="col-3 col-form-label">{{ __('inventory::inventory.max_qty') }}</label>
                    <div class="col-4">
                        <input type="number" min="0" step="1" class="form-control" id="max_qty" name="max_qty" value="{{ $maxQty }}" placeholder="0">
                        <small class="text-muted">Maximum stock level (optional)</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endif
