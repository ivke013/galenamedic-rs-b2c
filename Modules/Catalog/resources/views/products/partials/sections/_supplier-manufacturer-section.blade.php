@php
    $product = $product ?? null;
    $suppliers = $suppliers ?? collect();
    $supplierId = old('supplier_id', $product?->supplier_id ?? request()->query('supplier_id', ''));
    $supplierSku = old('supplier_sku', $product?->supplier_sku ?? '');
    $supplierProductUrl = old('supplier_product_url', $product?->supplier_product_url ?? '');
    $supplierPrice = old('supplier_price', $product?->supplier_price !== null ? (string) $product->supplier_price : '');
    $supplierPriceUpdatedAt = old('supplier_price_updated_at', $product?->supplier_price_updated_at?->format('Y-m-d H:i') ?? '');
    $supplierLastScrapedAt = old('supplier_last_scraped_at', $product?->supplier_last_scraped_at?->format('Y-m-d H:i') ?? '');
    $source = old('source', $product?->source ?? 'manual');
    $manufacturerCode = old('manufacturer_code', $product?->manufacturer_code ?? '');
    $manufacturerProductName = old('manufacturer_product_name', $product?->manufacturer_product_name ?? '');
    $sourceOptions = [
        'manual' => __('catalog::catalog.source_manual'),
        'scraping' => __('catalog::catalog.source_scraping'),
        'csv' => __('catalog::catalog.source_csv'),
        'api' => __('catalog::catalog.source_api'),
    ];
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#supplierManufacturerSection" aria-expanded="false" aria-controls="supplierManufacturerSection">
            <span class="accordion-title">{{ __('catalog::catalog.supplier_manufacturer') }}</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="supplierManufacturerSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="border-bottom pb-4 mb-4">
                    <h6 class="text-muted text-uppercase mb-3">{{ __('catalog::catalog.supplier_data') }}</h6>
                    <div class="form-group row mb-3">
                        <label for="supplier_id" class="col-3 col-form-label">{{ __('catalog::catalog.supplier') }}</label>
                        <div class="col-9">
                            <select class="form-select" id="supplier_id" name="supplier_id">
                                <option value="">{{ __('catalog::catalog.select_supplier') }}</option>
                                @foreach($suppliers as $s)
                                    <option value="{{ $s->id }}" {{ (string)$supplierId === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}{{ $s->code ? ' (' . $s->code . ')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group row mb-3">
                        <label for="supplier_sku" class="col-3 col-form-label">{{ __('catalog::catalog.supplier_sku') }}</label>
                        <div class="col-9">
                            <input type="text" class="form-control" id="supplier_sku" name="supplier_sku" value="{{ $supplierSku }}" placeholder="{{ __('catalog::catalog.supplier_sku_hint') }}">
                        </div>
                    </div>
                    <div class="form-group row mb-3">
                        <label for="supplier_product_url" class="col-3 col-form-label">{{ __('catalog::catalog.supplier_product_url') }}</label>
                        <div class="col-9">
                            <input type="url" class="form-control" id="supplier_product_url" name="supplier_product_url" value="{{ $supplierProductUrl }}" placeholder="https://...">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row mb-3">
                                <label for="supplier_price" class="col-6 col-form-label">{{ __('catalog::catalog.supplier_price') }}</label>
                                <div class="col-6">
                                    <input type="number" step="0.01" min="0" class="form-control" id="supplier_price" name="supplier_price" value="{{ $supplierPrice }}" placeholder="0.00">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row mb-3">
                                <label for="source" class="col-6 col-form-label">{{ __('catalog::catalog.source') }}</label>
                                <div class="col-6">
                                    <select class="form-select" id="source" name="source">
                                        @foreach($sourceOptions as $val => $label)
                                            <option value="{{ $val }}" {{ $source === $val ? 'selected' : '' }}>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group row mb-3">
                                <label for="supplier_price_updated_at" class="col-6 col-form-label">{{ __('catalog::catalog.supplier_price_updated_at') }}</label>
                                <div class="col-6">
                                    <input type="datetime-local" class="form-control" id="supplier_price_updated_at" name="supplier_price_updated_at" value="{{ $supplierPriceUpdatedAt }}">
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group row mb-3">
                                <label for="supplier_last_scraped_at" class="col-6 col-form-label">{{ __('catalog::catalog.supplier_last_scraped_at') }}</label>
                                <div class="col-6">
                                    <input type="datetime-local" class="form-control" id="supplier_last_scraped_at" name="supplier_last_scraped_at" value="{{ $supplierLastScrapedAt }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <h6 class="text-muted text-uppercase mb-3">{{ __('catalog::catalog.manufacturer_data') }}</h6>
                    <div class="form-group row mb-3">
                        <label for="manufacturer_code" class="col-3 col-form-label">{{ __('catalog::catalog.manufacturer_code') }}</label>
                        <div class="col-9">
                            <input type="text" class="form-control" id="manufacturer_code" name="manufacturer_code" value="{{ $manufacturerCode }}" placeholder="{{ __('catalog::catalog.manufacturer_code_hint') }}">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label for="manufacturer_product_name" class="col-3 col-form-label">{{ __('catalog::catalog.manufacturer_product_name') }}</label>
                        <div class="col-9">
                            <input type="text" class="form-control" id="manufacturer_product_name" name="manufacturer_product_name" value="{{ $manufacturerProductName }}" placeholder="{{ __('catalog::catalog.manufacturer_product_name_hint') }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
