@extends('layouts.app')

@push('styles')
<link href="{{ asset('modules/catalog/css/products-index.css') }}" rel="stylesheet" type="text/css">
@endpush

@section('page-title', __('catalog::catalog.products'))

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('catalog::catalog.products'),
    'breadcrumbs' => [
        ['label' => __('admin.catalog'), 'url' => route('catalog.products.index')],
        ['label' => __('catalog::catalog.products'), 'url' => null],
    ],
])
@endsection

@section('content')
{{-- Page Main Actions - Row 1: Active Filters (left) + Actions (right) --}}
<div class="page-main-actions">
    <div class="page-actions">
        {{-- Active Filters (Left) --}}
        <div class="active-filters">
            @php
                $activeFilters = [];
                if (!empty($filters['id_from']) || !empty($filters['id_to'])) {
                    $idRange = ($filters['id_from'] ?? '') . ' - ' . ($filters['id_to'] ?? '');
                    $activeFilters[] = ['label' => 'ID', 'value' => trim($idRange, ' -'), 'key' => 'id_range'];
                }
                if (!empty($filters['search'])) $activeFilters[] = ['label' => 'Name', 'value' => $filters['search'], 'key' => 'search'];
                if ($filters['enabled'] !== '' && $filters['enabled'] !== null) $activeFilters[] = ['label' => 'Enabled', 'value' => ($filters['enabled'] === '1' || $filters['enabled'] === 'true') ? 'Yes' : 'No', 'key' => 'enabled'];
                if (!empty($filters['brand_id'])) {
                    $brand = $brands->firstWhere('id', $filters['brand_id']);
                    if ($brand) $activeFilters[] = ['label' => 'Brand', 'value' => $brand->getName(), 'key' => 'brand_id'];
                }
                if (!empty($filters['category_id'])) {
                    $category = $categories->firstWhere('id', $filters['category_id']);
                    if ($category) $activeFilters[] = ['label' => 'Category', 'value' => $category->name, 'key' => 'category_id'];
                }
                if (!empty($filters['sku'])) $activeFilters[] = ['label' => 'SKU', 'value' => $filters['sku'], 'key' => 'sku'];
                if (!empty($filters['type'])) {
                    $typeLabels = ['simple' => 'Simple', 'configurable' => 'Configurable', 'grouped' => 'Grouped', 'virtual' => 'Virtual', 'bundle' => 'Bundle', 'downloadable' => 'Downloadable'];
                    $activeFilters[] = ['label' => 'Type', 'value' => $typeLabels[$filters['type']] ?? $filters['type'], 'key' => 'type'];
                }
                if (!empty($filters['availability'])) {
                    $avLabels = ['available' => 'Available', 'on_request' => 'On request', 'unavailable' => 'Out of stock'];
                    $activeFilters[] = ['label' => 'Availability', 'value' => $avLabels[$filters['availability']] ?? $filters['availability'], 'key' => 'availability'];
                }
                if (!empty($filters['seo_status'])) {
                    $seoLabels = [
                        'ok' => 'SEO OK',
                        'missing_title' => 'Missing title',
                        'missing_description' => 'Missing description',
                        'title_too_short' => 'Title too short',
                        'title_too_long' => 'Title too long',
                        'description_too_short' => 'Description too short',
                        'description_too_long' => 'Description too long',
                    ];
                    $activeFilters[] = ['label' => 'SEO Status', 'value' => $seoLabels[$filters['seo_status']] ?? $filters['seo_status'], 'key' => 'seo_status'];
                }
                if (!empty($filters['visibility'])) {
                    $visLabels = ['catalog' => 'Catalog', 'search' => 'Search', 'both' => 'Catalog, Search', 'not_visible' => 'Not Visible'];
                    $activeFilters[] = ['label' => 'Visibility', 'value' => $visLabels[$filters['visibility']] ?? $filters['visibility'], 'key' => 'visibility'];
                }
                if (!empty($filters['source'])) {
                    $sourceLabels = ['manual' => 'Manual', 'scraping' => 'Scraping', 'csv' => 'CSV', 'api' => 'API'];
                    $activeFilters[] = ['label' => __('catalog::catalog.source'), 'value' => $sourceLabels[$filters['source']] ?? $filters['source'], 'key' => 'source'];
                }
                if (!empty($filters['supplier_id'])) {
                    $supplier = ($suppliers ?? collect())->firstWhere('id', $filters['supplier_id']);
                    if ($supplier) $activeFilters[] = ['label' => __('catalog::catalog.supplier'), 'value' => $supplier->name, 'key' => 'supplier_id'];
                }
                if (!empty($filters['price_from']) || !empty($filters['price_to'])) {
                    $priceRange = '';
                    if (!empty($filters['price_from'])) $priceRange .= $filters['price_from'];
                    $priceRange .= ' - ';
                    if (!empty($filters['price_to'])) $priceRange .= $filters['price_to'];
                    $activeFilters[] = ['label' => 'Price', 'value' => $priceRange, 'key' => 'price'];
                }
            @endphp
                @foreach($activeFilters as $filter)
                @php
                    $removeKeys = $filter['key'] === 'price' ? ['price_from', 'price_to'] : ($filter['key'] === 'id_range' ? ['id_from', 'id_to'] : [$filter['key']]);
                    $removeFilterParams = request()->except(array_merge($removeKeys, ['page']));
                    $removeFilterParams = array_filter($removeFilterParams, function($value) {
                        return $value !== '' && $value !== null;
                    });
                @endphp
                <div class="filter-chip">
                    <span class="filter-label">{{ $filter['label'] }}:</span>
                    <span class="filter-value">{{ $filter['value'] }}</span>
                    <a href="{{ route('catalog.products.index', $removeFilterParams) }}" class="filter-remove" title="Remove filter">×</a>
                </div>
            @endforeach
        </div>

        {{-- Store View Selector (Left side of actions) --}}
        <div class="page-actions-left" style="display: flex; align-items: center; gap: 0.5rem;">
            <svg width="18" height="18" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0; color: #666;">
                <path d="M2 2.5a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 .5.5v11a.5.5 0 0 1-.5.5h-11a.5.5 0 0 1-.5-.5v-11zM3 3v10h10V3H3zm2 1h6v1H5V4zm0 2h6v1H5V6zm0 2h6v1H5V8zm0 2h4v1H5v-1z" fill="currentColor"/>
            </svg>
            <select class="admin__control-select" id="store-scope-select" style="width: auto; min-width: 12rem; padding: 0.5rem 1rem; font-size: 1.1rem; border: 1px solid #adadad; border-radius: 0.3rem;">
                <option value="" {{ ($filters['store_id'] ?? '') === '' ? 'selected' : '' }}>All Store Views</option>
                @foreach($stores ?? [] as $store)
                    <option value="{{ $store->id }}" {{ ($filters['store_id'] ?? '') == $store->id ? 'selected' : '' }}>{{ $store->name }}</option>
                @endforeach
            </select>
        </div>

        {{-- Actions (Right) --}}
        <div class="page-actions-buttons">
            <button type="button" class="action-default" id="duplicates-modal-btn" style="background: #f5f5f5; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; cursor: pointer;">
                <span>Provera duplikata</span>
            </button>
            <div id="add_new_product" title="Add Product" class="actions-split">
                <a href="{{ route('catalog.products.create') }}" id="add_new_product-button" title="Add Product" class="action-default primary add">
                    <span>Add Product</span>
                </a>
                <button title="Add Product" class="action-toggle primary add" onclick="this.closest('.actions-split').classList.toggle('show')">
                </button>
                <ul class="dropdown-menu">
                    <li><a href="{{ route('catalog.products.create', ['type' => 'simple']) }}" class="item item-default">Simple Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'configurable']) }}" class="item">Configurable Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'grouped']) }}" class="item">Grouped Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'virtual']) }}" class="item">Virtual Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'bundle']) }}" class="item">Bundle Product</a></li>
                    <li><a href="{{ route('catalog.products.create', ['type' => 'downloadable']) }}" class="item">Downloadable Product</a></li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- Search Row with Store View, Columns, and Filters --}}
<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; margin: 0 0 0 0; background: #fff; border-bottom: 1px solid #e3e3e3; display: block !important; visibility: visible !important;">
    <div class="data-grid-search-control-wrap" style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
        <div id="search-wrap" style="display: flex; gap: 0.5rem; align-items: center; flex: 1;">
            <label class="data-grid-search-label" style="font-size: 1.1rem; color: #303030;">Search</label>
            <div style="position: relative; display: inline-block;">
                <input id="products-search-input" class="admin__control-text data-grid-search-control" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Search by keyword" style="width: 20rem; padding: 0.5rem 2rem 0.5rem 0.8rem; font-size: 1.1rem;" data-index-url="{{ route('catalog.products.index') }}">
                <button type="button" id="search-reset-btn" class="search-reset-x" title="Reset search" style="display: {{ !empty($filters['search']) ? 'flex' : 'none' }}; position: absolute; right: 0.5rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: #999; cursor: pointer; padding: 0; width: 1.4rem; height: 1.4rem; align-items: center; justify-content: center; border-radius: 50%; font-size: 1.3rem; line-height: 1;">×</button>
            </div>
            <button class="action-submit" type="button" id="search-submit-btn" style="padding: 0.5rem 1rem; font-size: 1.1rem; background: #fff; border: 1px solid #adadad; color: #303030; border-radius: 0.3rem; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem;" title="Search">
                <svg width="20" height="20" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                    <path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04 0.062.078 0.098 0.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z" fill="currentColor"/>
                </svg>
            </button>
        </div>
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            @php
                $hasActiveFilters = count($activeFilters ?? []) > 0;
            @endphp
            {{-- Reset all filters - visible only when filters are active --}}
            <a href="{{ route('catalog.products.index') }}" id="reset-all-filters-btn" class="action-default" title="Reset filters" style="background: #f5f5f5; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; cursor: pointer; text-decoration: none; display: {{ $hasActiveFilters ? 'inline-flex' : 'none' }}; align-items: center; gap: 0.5rem;">
                <span style="font-size: 1.2rem; line-height: 1;">×</span>
                <span>Reset</span>
            </a>
            {{-- Filters Toggle Button --}}
            <button class="action-default" data-action="grid-filter-expand" type="button" id="filters-toggle-btn" onclick="toggleFilters()" style="background: #e3e3e3; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #514943; border-radius: 0.3rem; cursor: pointer; position: relative; display: inline-flex; align-items: center; gap: 0.5rem;">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                    <path d="M1.5 3.5a.5.5 0 0 1 .5-.5h12a.5.5 0 0 1 0 1H2a.5.5 0 0 1-.5-.5zM3 7.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5zm2 4a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5z" fill="currentColor"/>
                </svg>
                <span>Filters</span>
                <span style="display: inline-block; margin-left: 0; transition: transform 0.2s ease-in-out;">▼</span>
            </button>

            {{-- Columns Selector (Second) --}}
            <div class="admin__action-dropdown-wrap admin__data-grid-action-columns" id="columns-dropdown-wrap" style="position: relative;">
                <button class="admin__action-dropdown" type="button" onclick="
                    const dropdown = document.getElementById('columns-dropdown-wrap');
                    const isOpen = dropdown.classList.contains('show');
                    dropdown.classList.toggle('show');
                    if (!isOpen) {
                        setTimeout(() => {
                            const menu = dropdown.querySelector('.admin__action-dropdown-menu');
                            // Removed drag & drop from dropdown - now in thead
                            // No need to initialize dropdown drag & drop anymore
                        }, 50);
                    }
                " style="background: #fff; border: 1px solid #adadad; padding: 0.5rem 1rem; font-size: 1.1rem; color: #303030; border-radius: 0.3rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg" style="flex-shrink: 0;">
                        <path d="M2 2.5a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5zm0 3a.5.5 0 0 1 .5-.5h11a.5.5 0 0 1 0 1h-11a.5.5 0 0 1-.5-.5z" fill="currentColor"/>
                    </svg>
                    <span class="admin__action-dropdown-text">Columns</span>
                </button>
                <div class="admin__action-dropdown-menu admin__data-grid-action-columns-menu _overflow" onclick="event.stopPropagation()" style="position: absolute; top: 100%; right: 0; left: auto; min-width: 50rem; max-width: 90vw; z-index: 1000;">
                    <div class="admin__action-dropdown-menu-header">{{ $visibleColumnsCount }} out of {{ $totalColumnsCount }} visible</div>
                    <div class="admin__action-dropdown-menu-content" id="columns-list" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.5rem 1rem; max-height: 30rem; overflow-y: auto;">
                        @foreach($availableColumns as $column)
                        <div class="admin__field-option column-item" data-column-key="{{ $column['key'] }}">
                            <input class="admin__control-checkbox" type="checkbox" id="col-{{ $column['key'] }}" name="visible_columns[]" value="{{ $column['key'] }}" {{ $column['visible'] ? 'checked' : '' }} onchange="updateVisibleColumnsCount()" onclick="event.stopPropagation()">
                            <label class="admin__field-label" for="col-{{ $column['key'] }}" onclick="event.stopPropagation()">{{ $column['label'] }}</label>
                        </div>
                        @endforeach
                    </div>
                    <div class="admin__action-dropdown-menu-footer">
                        <div class="admin__action-dropdown-footer-secondary-actions"><button class="action-tertiary" type="button">Reset</button></div>
                        <div class="admin__action-dropdown-footer-main-actions"><button class="action-tertiary" type="button" onclick="this.closest('.admin__action-dropdown-wrap').classList.remove('show')">Cancel</button></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Filters Section - Full Width Below Search Row --}}
<div id="filters-container" class="admin__data-grid-header" style="padding: 0; margin: 0 0 1rem 0; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div class="data-grid-filters-actions-wrap">
        {{-- Filters Panel --}}
        <div class="admin__data-grid-filters-wrap" data-part="filter-form" style="display: block; position: relative; width: 100%; border: none; border-radius: 0; box-shadow: none; padding: 2rem; margin: 0;">
                <fieldset class="admin__fieldset admin__data-grid-filters">
                    <legend class="admin__filters-legend">
                        <span>Advanced filter</span>
                    </legend>
                    <form id="advanced-filters-form" method="GET" action="{{ route('catalog.products.index') }}">
                        <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 20 }}">
                        <input type="hidden" name="sort_by" value="{{ $filters['sort_by'] ?? 'id' }}">
                        <input type="hidden" name="sort_dir" value="{{ $filters['sort_dir'] ?? 'desc' }}">
                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                            {{-- Row 1: ID, Price, Quantity, Store View --}}
                            
                            {{-- ID Range --}}
                            <fieldset class="admin__form-field" style="margin: 0;">
                                <legend class="admin__form-field-legend" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">ID</legend>
                                <div style="display: flex; gap: 0.5rem;">
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                        <input class="admin__control-text" type="number" name="id_from" value="{{ $filters['id_from'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                        <input class="admin__control-text" type="number" name="id_to" value="{{ $filters['id_to'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Price Range --}}
                            <fieldset class="admin__form-field" style="margin: 0;">
                                <legend class="admin__form-field-legend" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Price</legend>
                                <div style="display: flex; gap: 0.5rem;">
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                        <input class="admin__control-text" type="number" name="price_from" value="{{ $filters['price_from'] ?? '' }}" step="0.01" placeholder="" style="width: 100%;">
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                        <input class="admin__control-text" type="number" name="price_to" value="{{ $filters['price_to'] ?? '' }}" step="0.01" placeholder="" style="width: 100%;">
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Quantity Range --}}
                            <fieldset class="admin__form-field" style="margin: 0;">
                                <legend class="admin__form-field-legend" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Quantity</legend>
                                <div style="display: flex; gap: 0.5rem;">
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">from</label>
                                        <input class="admin__control-text" type="number" name="quantity_from" value="{{ $filters['quantity_from'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                    <div style="flex: 1;">
                                        <label class="admin__form-field-label" style="font-size: 0.9rem; margin-bottom: 0.25rem;">to</label>
                                        <input class="admin__control-text" type="number" name="quantity_to" value="{{ $filters['quantity_to'] ?? '' }}" placeholder="" style="width: 100%;">
                                    </div>
                                </div>
                            </fieldset>

                            {{-- Store View --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Store View</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="store_id" style="width: 100%;">
                                        <option value="">All Store Views</option>
                                        @foreach($stores ?? [] as $store)
                                            <option value="{{ $store->id }}" {{ ($filters['store_id'] ?? '') == $store->id ? 'selected' : '' }}>{{ $store->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                            {{-- Row 2: Name, Type, SKU --}}
                            
                            {{-- Name --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Name</label>
                                <div class="admin__form-field-control">
                                    <input class="admin__control-text" type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="" style="width: 100%;">
                                </div>
                            </div>

                            {{-- Type --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Type</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="type" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="simple" {{ ($filters['type'] ?? '') === 'simple' ? 'selected' : '' }}>Simple Product</option>
                                        <option value="configurable" {{ ($filters['type'] ?? '') === 'configurable' ? 'selected' : '' }}>Configurable Product</option>
                                        <option value="grouped" {{ ($filters['type'] ?? '') === 'grouped' ? 'selected' : '' }}>Grouped Product</option>
                                        <option value="virtual" {{ ($filters['type'] ?? '') === 'virtual' ? 'selected' : '' }}>Virtual Product</option>
                                        <option value="bundle" {{ ($filters['type'] ?? '') === 'bundle' ? 'selected' : '' }}>Bundle Product</option>
                                        <option value="downloadable" {{ ($filters['type'] ?? '') === 'downloadable' ? 'selected' : '' }}>Downloadable Product</option>
                                    </select>
                                </div>
                            </div>

                            {{-- SKU --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">SKU</label>
                                <div class="admin__form-field-control">
                                    <input class="admin__control-text" type="text" name="sku" value="{{ $filters['sku'] ?? '' }}" placeholder="" style="width: 100%;">
                                </div>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; margin-bottom: 1.5rem;">
                            {{-- Row 3: Visibility, Status, Brand --}}
                            
                            {{-- Visibility --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Visibility</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="visibility" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="catalog" {{ ($filters['visibility'] ?? '') === 'catalog' ? 'selected' : '' }}>Catalog</option>
                                        <option value="search" {{ ($filters['visibility'] ?? '') === 'search' ? 'selected' : '' }}>Search</option>
                                        <option value="both" {{ ($filters['visibility'] ?? '') === 'both' ? 'selected' : '' }}>Catalog, Search</option>
                                        <option value="not_visible" {{ ($filters['visibility'] ?? '') === 'not_visible' ? 'selected' : '' }}>Not Visible Individually</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Enabled --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Enabled</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="enabled" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="1" {{ ($filters['enabled'] ?? '') === '1' ? 'selected' : '' }}>Yes</option>
                                        <option value="0" {{ ($filters['enabled'] ?? '') === '0' ? 'selected' : '' }}>No</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Brand (Select2 searchable) --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Brand</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="brand_id" id="filter-brand-id" style="width: 100%;">
                                        <option value=""> </option>
                                        @foreach($brands as $brand)
                                            <option value="{{ $brand->id }}" {{ ($filters['brand_id'] ?? '') == $brand->id ? 'selected' : '' }}>{{ $brand->getName() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Category (Select2 searchable, same as Brand) --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Category</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="category_id" id="filter-category-id" style="width: 100%;">
                                        <option value=""> </option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" {{ ($filters['category_id'] ?? '') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Source --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">{{ __('catalog::catalog.source') }}</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="source" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="manual" {{ ($filters['source'] ?? '') === 'manual' ? 'selected' : '' }}>{{ __('catalog::catalog.source_manual') }}</option>
                                        <option value="scraping" {{ ($filters['source'] ?? '') === 'scraping' ? 'selected' : '' }}>{{ __('catalog::catalog.source_scraping') }}</option>
                                        <option value="csv" {{ ($filters['source'] ?? '') === 'csv' ? 'selected' : '' }}>{{ __('catalog::catalog.source_csv') }}</option>
                                        <option value="api" {{ ($filters['source'] ?? '') === 'api' ? 'selected' : '' }}>{{ __('catalog::catalog.source_api') }}</option>
                                    </select>
                                </div>
                            </div>

                            {{-- Supplier --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">{{ __('catalog::catalog.supplier') }}</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="supplier_id" style="width: 100%;">
                                        <option value=""> </option>
                                        @foreach($suppliers ?? [] as $supplier)
                                            <option value="{{ $supplier->id }}" {{ ($filters['supplier_id'] ?? '') == $supplier->id ? 'selected' : '' }}>{{ $supplier->name }}{{ $supplier->code ? ' (' . $supplier->code . ')' : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            {{-- Availability --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">Availability</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="availability" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="available" {{ ($filters['availability'] ?? '') === 'available' ? 'selected' : '' }}>Available</option>
                                        <option value="on_request" {{ ($filters['availability'] ?? '') === 'on_request' ? 'selected' : '' }}>On request</option>
                                        <option value="unavailable" {{ ($filters['availability'] ?? '') === 'unavailable' ? 'selected' : '' }}>Out of stock</option>
                                    </select>
                                </div>
                            </div>

                            {{-- SEO Status --}}
                            <div class="admin__form-field" style="margin: 0;">
                                <label class="admin__form-field-label" style="font-weight: bold; font-size: 1.1rem; margin-bottom: 0.5rem;">SEO Status</label>
                                <div class="admin__form-field-control">
                                    <select class="admin__control-select" name="seo_status" style="width: 100%;">
                                        <option value=""> </option>
                                        <option value="ok" {{ ($filters['seo_status'] ?? '') === 'ok' ? 'selected' : '' }}>OK</option>
                                        <option value="missing_title" {{ ($filters['seo_status'] ?? '') === 'missing_title' ? 'selected' : '' }}>Missing title</option>
                                        <option value="missing_description" {{ ($filters['seo_status'] ?? '') === 'missing_description' ? 'selected' : '' }}>Missing description</option>
                                        <option value="title_too_short" {{ ($filters['seo_status'] ?? '') === 'title_too_short' ? 'selected' : '' }}>Title too short</option>
                                        <option value="title_too_long" {{ ($filters['seo_status'] ?? '') === 'title_too_long' ? 'selected' : '' }}>Title too long</option>
                                        <option value="description_too_short" {{ ($filters['seo_status'] ?? '') === 'description_too_short' ? 'selected' : '' }}>Description too short</option>
                                        <option value="description_too_long" {{ ($filters['seo_status'] ?? '') === 'description_too_long' ? 'selected' : '' }}>Description too long</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="admin__data-grid-filters-footer">
                            <button class="action-tertiary" type="button" onclick="toggleFilters()">Cancel</button>
                            <button class="action-secondary" type="submit">Apply Filters</button>
                        </div>
                    </form>
                </fieldset>
        </div>
    </div>
</div>


{{-- Actions & Pagination Row --}}
<div class="admin__data-grid-header" style="padding: 1rem 1.5rem; margin: 0 0 1rem 0; background: #fff; border-bottom: 1px solid #e3e3e3;">
    <div style="display: flex; justify-content: space-between; align-items: center;">
        <div style="display: flex; align-items: center; gap: 1rem;">
            <div class="action-select-wrap" style="position: relative;">
                <button class="action-select" type="button" title="Select Items" onclick="this.closest('.action-select-wrap').classList.toggle('_active')">
                    <span>Actions</span>
                </button>
                <div class="action-menu-items">
                    <ul class="action-menu">
                        <li>
                            <form method="POST" action="{{ route('catalog.products.mass-delete') }}" id="mass-delete-form" style="display: none;">
                                @csrf
                                @method('DELETE')
                                <input type="hidden" name="ids" id="mass-delete-ids">
                            </form>
                            <span class="action-menu-item" onclick="massAction('delete')">Delete</span>
                        </li>
                        <li>
                            <span class="action-menu-item" onclick="massOpenCategoriesModal()">{{ __('catalog::catalog.mass_categories_action') }}</span>
                        </li>
                        <li class="_parent">
                            <span class="action-menu-item" onclick="this.closest('li').classList.toggle('_active')">Change status</span>
                            <ul class="action-submenu">
                                <li>
                                    <form method="POST" action="{{ route('catalog.products.mass-update-status') }}" id="mass-enable-form" style="display: none;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="ids" id="mass-enable-ids">
                                        <input type="hidden" name="enabled" value="1">
                                    </form>
                                    <span class="action-menu-item" onclick="massAction('enable')">Enable</span>
                                </li>
                                <li>
                                    <form method="POST" action="{{ route('catalog.products.mass-update-status') }}" id="mass-disable-form" style="display: none;">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="ids" id="mass-disable-ids">
                                        <input type="hidden" name="enabled" value="0">
                                    </form>
                                    <span class="action-menu-item" onclick="massAction('disable')">Disable</span>
                                </li>
                            </ul>
                        </li>
                        <li>
                            <span class="action-menu-item" onclick="alert('Update attributes functionality coming soon')">Update attributes</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="admin__control-support-text" style="font-size: 1.1rem; color: #303030; font-weight: normal;">
                <span id="records-found">{{ $products->total() }} records found</span>
            </div>
            <div class="admin__control-support-text" id="selected-count-container" style="font-size: 1.1rem; color: #666; display: none;">
                <span id="selected-count">0</span> selected
            </div>
        </div>
        <div style="display: flex; align-items: center; gap: 1rem;">
            <div>
                    <div class="admin__data-grid-pager-wrap">
                        <div class="selectmenu">
                            <form method="GET" action="{{ route('catalog.products.index') }}" style="display: inline;">
                                @foreach(request()->except('per_page', 'page') as $key => $value)
                                    @if($value !== '' && $value !== null)
                                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                    @endif
                                @endforeach
                                <select class="admin__control-select" name="per_page" onchange="this.form.submit()" style="width: auto; display: inline-block;">
                                    @foreach([20, 30, 50, 100, 200] as $n)
                                        <option value="{{ $n }}" {{ ($filters['per_page'] ?? 20) == $n ? 'selected' : '' }}>{{ $n }}</option>
                                    @endforeach
                                </select>
                            </form>
                            <label class="admin__control-support-text" style="margin-left: 0.5rem;">per page</label>
                        </div>
                        <div class="admin__data-grid-pager">
                            @php
                                // Helper function to clean URL parameters
                                $cleanUrl = function($url) {
                                    if (!$url) return $url;
                                    $parsed = parse_url($url);
                                    if (!isset($parsed['query'])) return $url;
                                    
                                    parse_str($parsed['query'], $params);
                                    $params = array_filter($params, function($value) {
                                        return $value !== '' && $value !== null;
                                    });
                                    
                                    $query = http_build_query($params);
                                    $cleanUrl = $parsed['path'];
                                    if ($query) {
                                        $cleanUrl .= '?' . $query;
                                    }
                                    if (isset($parsed['fragment'])) {
                                        $cleanUrl .= '#' . $parsed['fragment'];
                                    }
                                    return $cleanUrl;
                                };
                            @endphp
                            @if($products->onFirstPage())
                                <button class="action-previous" type="button" disabled>Previous</button>
                            @else
                                <a href="{{ $cleanUrl($products->previousPageUrl()) }}" class="action-previous">Previous</a>
                            @endif
                            <input class="admin__control-text" type="number" value="{{ $products->currentPage() }}" style="width: 4rem; text-align: center;" readonly>
                            <label class="admin__control-support-text">of {{ $products->lastPage() }}</label>
                            @if($products->hasMorePages())
                                <a href="{{ $cleanUrl($products->nextPageUrl()) }}" class="action-next">Next</a>
                            @else
                                <button class="action-next" type="button" disabled>Next</button>
                            @endif
                        </div>
                    </div>
            </div>
        </div>
    </div>
</div>

{{-- Data Grid Table --}}
<div id="products-store-preloader" class="" aria-hidden="true">
    <div class="store-preloader-spinner"></div>
    <span class="store-preloader-msg">{{ __('catalog::catalog.loading_products_for_store') }}</span>
</div>
<div class="admin__data-grid" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
    <div class="admin__data-grid-wrapper" style="display: block !important; visibility: visible !important; opacity: 1 !important;">
        <table class="admin__data-grid-table">
            <thead>
                <tr>
                    <th class="data-grid-multicheck-cell">
                        <input class="admin__control-checkbox" type="checkbox" id="select-all">
                        <label for="select-all"></label>
                    </th>
                    @php
                        // Helper function to filter out empty parameters
                        $filterEmptyParams = function($params) {
                            return array_filter($params, function($value) {
                                return $value !== '' && $value !== null;
                            });
                        };
                        
                        $currentSort = $filters['sort_by'] ?? 'id';
                        $currentDir = $filters['sort_dir'] ?? 'desc';
                        $getSortUrl = function($column) use ($currentSort, $currentDir, $filters, $filterEmptyParams) {
                            $params = [];
                            
                            // Add only non-empty filter values
                            foreach ($filters as $key => $value) {
                                if ($key === 'sort_by' || $key === 'sort_dir' || $key === 'page') {
                                    continue; // Will be set separately
                                }
                                if ($value !== '' && $value !== null) {
                                    $params[$key] = $value;
                                }
                            }
                            
                            // Set sort parameters
                            if ($currentSort === $column) {
                                $params['sort_dir'] = $currentDir === 'asc' ? 'desc' : 'asc';
                            } else {
                                $params['sort_by'] = $column;
                                $params['sort_dir'] = 'asc';
                            }
                            
                            // Reset to first page
                            $params['page'] = 1;
                            
                            // Filter out empty params before generating URL
                            $params = $filterEmptyParams($params);
                            
                            return route('catalog.products.index', $params);
                        };
                        $getSortClass = function($column) use ($currentSort, $currentDir) {
                            if ($currentSort !== $column) return '';
                            return $currentDir === 'asc' ? '_ascend' : '_descend';
                        };
                    @endphp
                    <th class="data-grid-th _draggable" data-column="thumbnail">
                        <span class="data-grid-cell-content">Thumbnail</span>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('name') }} product-name-cell" data-column="name">
                        <a href="{{ $getSortUrl('name') }}">
                            <span class="data-grid-cell-content">Name</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('type') }} data-grid-cell-center" data-column="type">
                        <a href="{{ $getSortUrl('type') }}">
                            <span class="data-grid-cell-content">Type</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('sku') }}" data-column="sku">
                        <a href="{{ $getSortUrl('sku') }}">
                            <span class="data-grid-cell-content">SKU</span>
                        </a>
                    </th>
                    <th class="data-grid-th _draggable" data-column="brand">
                        <span class="data-grid-cell-content">Brand</span>
                    </th>
                    <th class="data-grid-th _draggable" data-column="supplier">
                        <span class="data-grid-cell-content">{{ __('catalog::catalog.supplier') }}</span>
                    </th>
                    <th class="data-grid-th _draggable" data-column="categories">
                        <span class="data-grid-cell-content">Categories</span>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('availability') }}" data-column="availability">
                        <a href="{{ $getSortUrl('availability') }}">
                            <span class="data-grid-cell-content">Availability</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('price') }}" data-column="price">
                        <a href="{{ $getSortUrl('price') }}">
                            <span class="data-grid-cell-content">Price</span>
                        </a>
                    </th>
                    <th class="data-grid-th _draggable" data-column="seo_status">
                        <span class="data-grid-cell-content">SEO Status</span>
                    </th>
                    <th class="data-grid-th _draggable" data-column="issues">
                        <span class="data-grid-cell-content">Issues</span>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('visibility') }}" data-column="visibility">
                        <a href="{{ $getSortUrl('visibility') }}">
                            <span class="data-grid-cell-content">Visibility</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('enabled') }}" data-column="status">
                        <a href="{{ $getSortUrl('enabled') }}">
                            <span class="data-grid-cell-content">Enabled</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('source') }}" data-column="source">
                        <a href="{{ $getSortUrl('source') }}">
                            <span class="data-grid-cell-content">{{ __('catalog::catalog.source') }}</span>
                        </a>
                    </th>
                    <th class="data-grid-th _sortable {{ $getSortClass('websites') }}" data-column="websites">
                        <a href="{{ $getSortUrl('websites') }}">
                            <span class="data-grid-cell-content">Websites</span>
                        </a>
                    </th>
                    <th class="data-grid-th" data-column="action">
                        <span class="data-grid-cell-content">Action</span>
                    </th>
                </tr>
            </thead>
            <tbody id="products-table-body">
                @php
                    $typeIcons = [
                        'simple' => ['icon' => '📦', 'label' => 'Simple product'],
                        'configurable' => ['icon' => '⚙️', 'label' => 'Configurable product'],
                        'grouped' => ['icon' => '🧩', 'label' => 'Grouped product'],
                        'bundle' => ['icon' => '🧰', 'label' => 'Bundle product'],
                        'virtual' => ['icon' => '💼', 'label' => 'Virtual product'],
                        'downloadable' => ['icon' => '🔽', 'label' => 'Downloadable product'],
                    ];
                    $availabilityLabels = ['available' => 'Available', 'on_request' => 'On request', 'unavailable' => 'Out of stock'];
                    $visibilityLabels = ['catalog' => 'Catalog', 'search' => 'Search', 'catalog_search' => 'Catalog, Search', 'not_visible' => 'Not Visible'];
                    $seoStatusLabels = [
                        'ok' => 'OK',
                        'missing_title' => 'Missing title',
                        'missing_description' => 'Missing description',
                        'title_too_short' => 'Title too short',
                        'title_too_long' => 'Title too long',
                        'description_too_short' => 'Description too short',
                        'description_too_long' => 'Description too long',
                        'duplicate_title' => 'Duplicate title',
                        'duplicate_description' => 'Duplicate description',
                        'duplicate_slug' => 'Duplicate slug',
                        'missing_slug' => 'Missing slug',
                    ];
                    $seoStatusClass = [
                        'ok' => 'bg-success',
                        'missing_title' => 'bg-danger',
                        'missing_description' => 'bg-warning',
                        'title_too_short' => 'bg-warning',
                        'title_too_long' => 'bg-warning',
                        'description_too_short' => 'bg-warning',
                        'description_too_long' => 'bg-warning',
                        'duplicate_title' => 'bg-danger',
                        'duplicate_description' => 'bg-danger',
                        'duplicate_slug' => 'bg-danger',
                        'missing_slug' => 'bg-secondary',
                    ];
                @endphp
                @forelse($products as $product)
                <tr>
                    <td class="data-grid-multicheck-cell">
                        <input class="admin__control-checkbox" type="checkbox" name="selected[]" value="{{ $product->id }}">
                    </td>
                    <td data-column="thumbnail">
                        @php
                            $primaryImage = $product->getMedia('images')->where('custom_properties.is_primary', true)->first()
                                ?? $product->getMedia('images')->first();
                            $thumbnailUrl = $primaryImage?->getUrl();
                        @endphp
                        @if($thumbnailUrl)
                            <img src="{{ $thumbnailUrl }}" alt="{{ $product->getName() }}" class="product-thumbnail">
                        @else
                            <div class="product-thumbnail" style="display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.9rem;">No image</div>
                        @endif
                    </td>
                    <td data-column="name" class="product-name-cell">
                        <a href="{{ route('catalog.products.edit', $product) }}" class="product-name-clamp" title="{{ $product->getName() }}">{{ $product->getName() }}</a>
                    </td>
                    <td data-column="type" class="data-grid-cell-center">
                        @php $t = $typeIcons[$product->type ?? 'simple'] ?? ['icon' => '📦', 'label' => 'Simple product']; @endphp
                        <span title="{{ $t['label'] }}" style="cursor: help; font-size: 1.1rem;">{{ $t['icon'] }}</span>
                    </td>
                    <td data-column="sku">{{ $product->sku ?? '-' }}</td>
                    <td data-column="brand">{{ $product->brand?->getName() ?? '-' }}</td>
                    <td data-column="supplier">{{ $product->supplier ? $product->supplier->name . ($product->supplier->code ? ' (' . $product->supplier->code . ')' : '') : '-' }}</td>
                    <td data-column="categories">
                        @if($product->categories->isNotEmpty())
                            @foreach($product->categories->take(2) as $cat)
                                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f5e9; color: #2e7d32;">{{ $cat->name }}</span>
                            @endforeach
                            @if($product->categories->count() > 2)
                                <span style="font-size: 0.85rem; color: #666;">+{{ $product->categories->count() - 2 }}</span>
                            @endif
                        @else
                            <span style="color: #999;">-</span>
                        @endif
                    </td>
                    <td data-column="availability">
                        @php $av = $product->availability ?? 'available'; @endphp
                        <span class="badge availability-badge availability-{{ $av }}" style="font-size: 0.8rem;">{{ $availabilityLabels[$av] ?? $av }}</span>
                    </td>
                    <td data-column="price">{{ number_format((float) $product->price, 2, ',', '.') }} RSD</td>
                    <td data-column="seo_status">
                        @php $seo = $product->seo_status ?? 'ok'; $seoLabel = $seoStatusLabels[$seo] ?? $seo; @endphp
                        <a href="{{ route('catalog.products.edit', $product) }}?open=seo#seo" class="seo-status-icon" title="{{ $seoLabel }} — Click to open SEO section">{{ $product->seo_status === 'ok' ? '✅' : '⚠️' }}</a>
                    </td>
                    <td data-column="issues">
                        @foreach($product->issues ?? [] as $issue)
                            @if($issue === 'no_image')
                                <span title="No image" style="cursor: help;">⚠️</span>
                            @elseif($issue === 'price_zero')
                                <span title="Price is zero" style="cursor: help;">⚠️</span>
                            @elseif($issue === 'no_category')
                                <span title="No category" style="cursor: help;">⚠️</span>
                            @elseif($issue === 'no_brand')
                                <span title="No brand" style="cursor: help;">⚠️</span>
                            @elseif($issue === 'no_description')
                                <span title="No description" style="cursor: help;">⚠️</span>
                            @elseif($issue === 'no_short_description')
                                <span title="No short description" style="cursor: help;">⚠️</span>
                            @elseif($issue === 'no_store')
                                <span title="No store assigned" style="cursor: help;">⚠️</span>
                            @else
                                <span title="{{ $issue }}" style="cursor: help;">⚠️</span>
                            @endif
                        @endforeach
                        @if(empty($product->issues))
                            <span style="color: #ccc;">—</span>
                        @endif
                    </td>
                    <td data-column="visibility">{{ $visibilityLabels[$product->visibility ?? 'catalog_search'] ?? $product->visibility }}</td>
                    <td data-column="status">
                        <span class="enabled-icon" title="{{ $product->enabled ? 'Enabled' : 'Disabled' }}" style="cursor: help; font-size: 1.1rem;">{{ $product->enabled ? '✓' : '✗' }}</span>
                    </td>
                    <td data-column="source">
                        @php
                            $sourceLabels = ['manual' => __('catalog::catalog.source_manual'), 'scraping' => __('catalog::catalog.source_scraping'), 'csv' => __('catalog::catalog.source_csv'), 'api' => __('catalog::catalog.source_api')];
                        @endphp
                        {{ $product->source ? ($sourceLabels[$product->source] ?? $product->source) : '-' }}
                    </td>
                    <td data-column="websites">
                        @if($product->stores->isNotEmpty())
                            @foreach($product->stores->take(2) as $store)
                                <span style="display: inline-block; padding: 0.2rem 0.5rem; margin: 0.1rem; border-radius: 0.25rem; font-size: 0.85rem; background: #e8f4fc; color: #1976d2;">{{ $store->name }}</span>
                            @endforeach
                            @if($product->stores->count() > 2)
                                <span style="font-size: 0.85rem; color: #666;">+{{ $product->stores->count() - 2 }}</span>
                            @endif
                        @else
                            <span style="color: #999;">-</span>
                        @endif
                    </td>
                    <td data-column="action">
                        <a href="{{ route('catalog.products.edit', $product) }}" style="color: #303030; text-decoration: none; font-weight: 500;">Edit</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="17" style="text-align: center; padding: 3rem; color: #666; font-size: 1.1rem;">
                        No products found
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@include('catalog::products.partials.duplicates-modal')
@include('catalog::products.partials.mass-categories-modal')

@push('scripts')
<script>
window.__PRODUCTS_INDEX_CONFIG__ = {
    url: '{{ route("catalog.products.index") }}',
    categoriesTreeUrl: '{{ route("catalog.categories.tree") }}',
    massCategoriesConfirm: {!! json_encode(__('catalog::catalog.mass_categories_confirm')) !!},
    massCategoriesSelectCategory: {!! json_encode(__('catalog::catalog.mass_categories_select_category')) !!},
    massCategoriesTreeError: {!! json_encode(__('catalog::catalog.mass_categories_tree_error')) !!},
    massCategoriesIntro: {!! json_encode(__('catalog::catalog.mass_categories_intro')) !!},
    duplicatesUrl: '{{ route("catalog.products.duplicates") }}',
    duplicatesIgnoreUrl: '{{ route("catalog.products.duplicates.ignore") }}',
    duplicatesExportUrl: '{{ route("catalog.products.duplicates.export") }}',
    success: {!! json_encode(session('success')) !!},
    error: {!! json_encode(session('error')) !!}
};
</script>
<script src="{{ asset('modules/catalog/js/products-index.js') }}"></script>
@endpush
@endsection
