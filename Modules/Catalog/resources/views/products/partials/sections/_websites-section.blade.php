@php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $websitesExpanded = !$isEdit;
    $storeIds = ($isEdit && $product) ? $product->stores->pluck('id')->toArray() : (($defaultStore = collect($stores ?? [])->first()) ? [$defaultStore->id] : []);
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button {{ $websitesExpanded ? '' : 'collapsed' }}" type="button" data-bs-toggle="collapse" data-bs-target="#websitesSection" aria-expanded="{{ $websitesExpanded ? 'true' : 'false' }}" aria-controls="websitesSection">
            <span class="accordion-title">Product in Websites</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="websitesSection" class="accordion-collapse collapse {{ $websitesExpanded ? 'show' : '' }}" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="form-group row">
                    <label class="col-3">Websites</label>
                    <div class="col-9">
                        @foreach($stores ?? [] as $store)
                            <div class="form-check">
                                <input class="form-check-input store-checkbox" type="checkbox" name="store_ids[]" data-store-id="{{ $store->id }}" value="{{ $store->id }}" id="store_{{ $store->id }}" {{ in_array($store->id, $storeIds, true) ? 'checked' : '' }}>
                                <label class="form-check-label" for="store_{{ $store->id }}">{{ $store->name }}</label>
                            </div>
                        @endforeach
                        <input type="hidden" id="store_ids" name="store_ids" value="{{ json_encode($storeIds) }}">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
