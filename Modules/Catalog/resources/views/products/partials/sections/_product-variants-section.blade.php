@php
    $product = $product ?? null;
@endphp
<div class="accordion-item config-variations-accordion-item" id="config-variations-accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#productVariantsSection" aria-expanded="false" aria-controls="productVariantsSection">
            <span class="config-var-header-inner d-flex align-items-center gap-2 flex-grow-1">
                <i class="ki-duotone ki-element-11 fs-4 config-var-header-icon"></i>
                <span class="accordion-title">{{ __('catalog::catalog.variations_tab', [], 'Variations') }}</span>
                <span class="config-var-badge" id="config-var-header-badge">0</span>
            </span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="productVariantsSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body pb-0">
            <div class="row">
                <div class="col-12">
                    <div class="form-group row">
                        <label class="col-3">{{ __('catalog::catalog.variations_tab', [], 'Variations') }}</label>
                        <div class="col-9">
                            <div id="variants-section" class="config-variations-panel">
                                <div class="config-var-card">
                                    <div class="config-var-header-selects d-flex flex-wrap align-items-end gap-3 mb-3 p-3 bg-light rounded">
                                        <div>
                                            <label class="form-label small mb-1">{{ __('catalog::catalog.attribute_1', [], 'Attribute 1') }}</label>
                                            <select class="form-select form-select-sm" id="variation-attr-1" style="min-width: 140px;">
                                                <option value="">{{ __('catalog::catalog.select_attribute', [], '— Select —') }}</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="form-label small mb-1">{{ __('catalog::catalog.attribute_2', [], 'Attribute 2') }}</label>
                                            <select class="form-select form-select-sm" id="variation-attr-2" style="min-width: 140px;">
                                                <option value="">{{ __('catalog::catalog.select_attribute', [], '— Select —') }}</option>
                                            </select>
                                        </div>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn config-attr-btn-primary btn-sm" id="generate-variants-btn" style="display: none;">
                                                <i class="ki-duotone ki-check-circle fs-6"></i> {{ __('catalog::catalog.generate_all', [], 'Generate all') }}
                                            </button>
                                            <button type="button" class="btn config-attr-btn-secondary btn-sm" id="add-manual-variant-btn" style="display: none;">
                                                <i class="ki-duotone ki-plus fs-6"></i> {{ __('catalog::catalog.add_manual', [], 'Add manual') }}
                                            </button>
                                        </div>
                                    </div>
                                    <div class="config-var-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <button type="button" class="btn config-attr-btn-secondary btn-sm" id="expand-all-variants">{{ __('catalog::catalog.expand_all', [], 'Expand all') }}</button>
                                            <button type="button" class="btn config-attr-btn-secondary btn-sm" id="collapse-all-variants">{{ __('catalog::catalog.collapse_all', [], 'Collapse all') }}</button>
                                            <button type="button" class="btn config-attr-btn-secondary btn-sm" id="select-all-variants">{{ __('catalog::catalog.select_all', [], 'Select All') }}</button>
                                        </div>
                                        <span class="config-attr-muted small" id="variants-count-label">0 {{ __('catalog::catalog.variations', [], 'variations') }}</span>
                                    </div>
                                    <div id="variants-loading" class="text-center py-5">
                                        <div class="spinner-border text-secondary mb-2" role="status" style="width: 2rem; height: 2rem;"><span class="visually-hidden">Loading...</span></div>
                                        <p class="config-attr-muted mb-0">{{ __('catalog::catalog.loading_variations', [], 'Loading variations, please wait...') }}</p>
                                    </div>
                                    <div id="variants-accordion-container" class="mx-auto" style="display: none; max-width: 900px;">
                                        <div class="accordion" id="variants-accordion"></div>
                                        <div class="config-var-bulk-actions mt-3 p-3 border rounded bg-light" id="variants-bulk-actions" style="display: none;">
                                            <div class="d-flex flex-wrap align-items-end gap-3">
                                                <div>
                                                    <label class="form-label small mb-1">{{ __('catalog::catalog.price', [], 'Price') }}</label>
                                                    <input type="number" class="form-control form-control-sm" id="bulk-variant-price" step="0.01" placeholder="{{ __('catalog::catalog.bulk_leave_empty', [], 'Leave empty') }}" style="min-width: 100px;">
                                                </div>
                                                <div>
                                                    <label class="form-label small mb-1">{{ __('catalog::catalog.status', [], 'Status') }}</label>
                                                    <select class="form-select form-select-sm" id="bulk-variant-status" style="min-width: 120px;">
                                                        <option value="">{{ __('catalog::catalog.bulk_leave_empty', [], 'Leave empty') }}</option>
                                                        <option value="active">{{ __('catalog::catalog.active', [], 'Active') }}</option>
                                                        <option value="inactive">{{ __('catalog::catalog.inactive', [], 'Inactive') }}</option>
                                                        <option value="draft">{{ __('catalog::catalog.draft', [], 'Draft') }}</option>
                                                    </select>
                                                </div>
                                                <button type="button" class="btn config-attr-btn-primary btn-sm" id="bulk-update-variants-btn">
                                                    <i class="ki-duotone ki-check fs-5"></i> {{ __('catalog::catalog.bulk_apply', [], 'Apply to Selected') }}
                                                </button>
                                                <button type="button" class="btn config-var-btn-danger btn-sm" id="delete-selected-variants">
                                                    <i class="ki-duotone ki-trash fs-5"></i> {{ __('catalog::catalog.delete_selected', [], 'Delete Selected') }}
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="variants-empty" class="text-center config-attr-empty py-5 rounded" style="display: none;">
                                        <i class="ki-duotone ki-element-11 fs-1 config-attr-muted d-block mb-2"></i>
                                        <p class="mb-0 config-attr-muted">{{ __('catalog::catalog.no_variants_help', [], 'No variants found. Select attributes and click "Generate Variants".') }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
