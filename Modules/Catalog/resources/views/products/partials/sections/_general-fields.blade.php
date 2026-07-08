@php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $type = $type ?? 'simple';
    $showPrice = !in_array($type, ['configurable', 'grouped'], true);
@endphp
<fieldset>
    @if(!$showPrice)
        <input type="hidden" name="price" value="0">
    @endif
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="enabled" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;">Enable Product</label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="enabled" name="enabled" value="1" {{ old('enabled', $product?->enabled ?? true) ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
            <div class="form-group row">
                <label for="is_bestseller" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;">{{ __('catalog::catalog.bestseller') }}</label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_bestseller" value="0">
                        <input class="form-check-input" type="checkbox" id="is_bestseller" name="is_bestseller" value="1" {{ old('is_bestseller', $product?->is_bestseller ?? false) ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
            <div class="form-group row">
                <label for="is_featured" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;">{{ __('catalog::catalog.featured') }}</label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="is_featured" value="0">
                        <input class="form-check-input" type="checkbox" id="is_featured" name="is_featured" value="1" {{ old('is_featured', $product?->is_featured ?? false) ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
            <div class="form-group row">
                <label for="show_on_homepage" class="col-3" style="display: flex; align-items: center; justify-content: flex-end; padding-right: 15px;">{{ __('catalog::catalog.show_on_homepage') }}</label>
                <div class="col-2" style="display: flex; align-items: center;">
                    <div class="form-check form-switch">
                        <input type="hidden" name="show_on_homepage" value="0">
                        <input class="form-check-input" type="checkbox" id="show_on_homepage" name="show_on_homepage" value="1" {{ old('show_on_homepage', $product?->show_on_homepage ?? false) ? 'checked' : '' }}>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="name" class="col-3">Product Name <span class="required">*</span></label>
                <div class="col-6">
                    <input type="text" class="form-control" id="name" name="name" value="{{ old('name', $product?->name ?? '') }}" required>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="sku" class="col-3">SKU @if($isEdit)<span class="required">*</span>@endif</label>
                <div class="col-6">
                    <input type="text" class="form-control" id="sku" name="sku" value="{{ old('sku', $product?->sku ?? '') }}" @if($isEdit) required @endif placeholder="{{ $isEdit ? '' : __('catalog::catalog.sku_auto_placeholder', [], 'Leave empty for auto (PR-00001…)') }}">
                    <div id="product-sku-feedback" class="feedback d-none"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="brand_id" class="col-3">Brand</label>
                <div class="col-6 d-flex gap-2 align-items-center flex-wrap">
                    <select class="form-control flex-grow-1" id="brand_id" name="brand_id" style="min-width: 200px;">
                        <option value="">{{ __('catalog::catalog.select_brand', [], 'Select Brand') }}</option>
                        @foreach($brands ?? [] as $brand)
                            <option value="{{ $brand->id }}" {{ old('brand_id', $product?->brand_id) == $brand->id ? 'selected' : '' }}>{{ $brand->getName() }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="btn btn-light-primary btn-sm" id="btn-add-brand" title="{{ __('catalog::catalog.add_brand', [], 'Add Brand') }}">
                        <i class="ki-duotone ki-plus fs-3"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>

    @if($showPrice)
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="price" class="col-3">Price <span class="required">*</span></label>
                <div class="col-2">
                    <input type="number" class="form-control" id="price" name="price" step="0.01" value="{{ old('price', $product ? $product->price : '') }}" {{ $showPrice ? 'required' : '' }}>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="special_price" class="col-3">Special Price</label>
                <div class="col-2">
                    <input type="number" class="form-control {{ $errors->has('special_price') ? 'is-invalid' : '' }}" id="special_price" name="special_price" step="0.01" value="{{ old('special_price', $product && $product->special_price ? $product->special_price : '') }}">
                    <div id="special_price_error" class="invalid-feedback" style="display: none;">{{ __('catalog::catalog.special_price_must_be_less_or_equal') }}</div>
                    @error('special_price')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
    </div>
    @endif

    @if(in_array($type, ['simple', 'configurable', 'bundle'], true))
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="stock_status" class="col-3">Stock Status</label>
                <div class="col-2">
                    <select class="form-control" id="stock_status" name="stock_status">
                        <option value="in_stock" {{ old('stock_status', $product?->stock_status ?? 'in_stock') === 'in_stock' ? 'selected' : '' }}>In Stock</option>
                        <option value="out_of_stock" {{ old('stock_status', $product?->stock_status ?? '') === 'out_of_stock' ? 'selected' : '' }}>Out of Stock</option>
                        <option value="backorder" {{ old('stock_status', $product?->stock_status ?? '') === 'backorder' ? 'selected' : '' }}>Backorder</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="availability" class="col-3">Availability</label>
                <div class="col-2">
                    <select class="form-control" id="availability" name="availability">
                        <option value="available" {{ old('availability', $product?->availability ?? 'available') === 'available' ? 'selected' : '' }}>Available</option>
                        <option value="on_request" {{ old('availability', $product?->availability ?? '') === 'on_request' ? 'selected' : '' }}>On request</option>
                        <option value="unavailable" {{ old('availability', $product?->availability ?? '') === 'unavailable' ? 'selected' : '' }}>Out of stock</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    @if(!in_array($type, ['virtual', 'bundle', 'downloadable'], true))
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="weight" class="col-3">Weight</label>
                <div class="col-2">
                    <input type="number" class="form-control" id="weight" name="weight" step="0.01" value="{{ old('weight', $product?->weight ?? '') }}">
                </div>
                <div class="col-2">
                    <select class="form-control {{ $errors->has('unit_of_measure_id') ? 'is-invalid' : '' }}" id="unit_of_measure_id" name="unit_of_measure_id">
                        <option value="">{{ __('catalog::catalog.select_unit', [], 'Select Unit') }}</option>
                        @foreach($unitsOfMeasure ?? [] as $unit)
                            <option value="{{ $unit->id }}" {{ old('unit_of_measure_id', $product?->unit_of_measure_id) == $unit->id ? 'selected' : '' }}>{{ $unit->symbol }} ({{ $unit->name }})</option>
                        @endforeach
                    </select>
                    <div id="unit_of_measure_error" class="invalid-feedback" style="display: none;">{{ __('catalog::catalog.weight_requires_unit') }}</div>
                    @error('unit_of_measure_id')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="visibility" class="col-3">Visibility</label>
                <div class="col-2">
                    <select class="form-control" id="visibility" name="visibility">
                        <option value="catalog_search" {{ old('visibility', $product?->visibility ?? 'catalog_search') === 'catalog_search' ? 'selected' : '' }}>Catalog, Search</option>
                        <option value="catalog" {{ old('visibility', $product?->visibility ?? '') === 'catalog' ? 'selected' : '' }}>Catalog</option>
                        <option value="search" {{ old('visibility', $product?->visibility ?? '') === 'search' ? 'selected' : '' }}>Search</option>
                        <option value="not_visible" {{ old('visibility', $product?->visibility ?? '') === 'not_visible' ? 'selected' : '' }}>Not Visible</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="categories" class="col-3">{{ __('catalog::catalog.categories', [], 'Categories') }} <span class="text-danger">*</span></label>
                <div class="col-5">
                    <div class="category-select-wrapper" style="position: relative; width: 100%;">
                        <input type="text" class="form-control" id="category-select-input" placeholder="Select..." readonly style="cursor: pointer; width: 100%;">
                        <input type="hidden" id="category_ids" name="category_ids" value="">
                        <div class="dropdown-menu category-dropdown-menu" id="category-dropdown" style="max-height: 400px; padding: 0; position: absolute; top: 100%; left: 0; right: 0; margin-top: 2px; z-index: 1000; min-width: 100%;">
                            <div style="padding: 10px; border-bottom: 1px solid #e3e3e3;">
                                <div style="font-weight: 600; margin-bottom: 5px;">Categories [global]</div>
                                <input type="text" class="form-control" id="category-search" placeholder="Search categories..." style="margin-top: 8px;">
                            </div>
                            <div id="category-tree-list" style="max-height: 300px; overflow-y: auto; padding: 10px;"></div>
                            <div style="padding: 10px; border-top: 1px solid #e3e3e3; text-align: center;">
                                <button type="button" class="btn btn-secondary btn-sm" id="category-done-btn" style="width: 100px;">Done</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-2">
                    <button type="button" class="btn btn-secondary" id="add-category-btn">Add New Category</button>
                </div>
            </div>
        </div>
    </div>

    @if(!in_array($type, ['virtual', 'bundle', 'downloadable'], true))
    <div class="row">
        <div class="col-12">
            <div class="form-group row">
                <label for="country_of_manufacture" class="col-3">Country of Manufacture</label>
                <div class="col-3">
                    <div class="country-select-wrapper" style="position: relative; width: 100%;">
                        @php
                            $selectedCountry = old('country_of_manufacture', $product?->country_of_manufacture ?? '');
                            $selectedCountryName = ($countries ?? collect())->firstWhere('code', $selectedCountry)?->name ?? '';
                        @endphp
                        <input type="text" class="form-control" id="country-select-input" placeholder="Select Country..." readonly style="cursor: pointer; width: 100%;" value="{{ $selectedCountryName }}">
                        <input type="hidden" id="country_of_manufacture" name="country_of_manufacture" value="{{ $selectedCountry }}">
                        <div class="dropdown-menu country-dropdown-menu" id="country-dropdown" style="max-height: 400px; padding: 0; position: absolute; top: 100%; left: 0; right: 0; margin-top: 2px; z-index: 1000; min-width: 100%; display: none;">
                            <div style="padding: 10px; border-bottom: 1px solid #e3e3e3;">
                                <div style="font-weight: 600; margin-bottom: 5px;">Select Country</div>
                                <input type="text" class="form-control" id="country-search" placeholder="Search countries..." style="margin-top: 8px;">
                            </div>
                            <div id="country-list" style="max-height: 300px; overflow-y: auto; padding: 10px;">
                                <div class="country-item {{ $selectedCountry === '' ? 'selected' : '' }}" data-country-code="" style="padding: 5px 0; display: flex; align-items: center; cursor: pointer;">
                                    <span class="country-name" style="flex: 1;">None</span>
                                </div>
                                @foreach($countries ?? [] as $country)
                                <div class="country-item {{ $selectedCountry === $country->code ? 'selected' : '' }}" data-country-code="{{ $country->code }}" style="padding: 5px 0; display: flex; align-items: center; cursor: pointer;">
                                    <span class="country-name" style="flex: 1;">{{ $country->name }}</span>
                                </div>
                                @endforeach
                            </div>
                            <div style="padding: 10px; border-top: 1px solid #e3e3e3; text-align: center;">
                                <button type="button" class="btn btn-secondary btn-sm" id="country-done-btn" style="width: 100px;">Done</button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</fieldset>
