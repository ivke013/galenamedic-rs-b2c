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
                                    <div class="config-var-toolbar d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <button type="button" class="btn config-attr-btn-primary btn-sm" id="generate-variants-btn" style="display: none;">
                                                <i class="ki-duotone ki-plus fs-6"></i> {{ __('catalog::catalog.generate_variants', [], 'Generate Variants') }}
                                            </button>
                                            <button type="button" class="btn config-attr-btn-secondary btn-sm" id="expand-all-variants">{{ __('catalog::catalog.expand_all', [], 'Expand all') }}</button>
                                            <button type="button" class="btn config-attr-btn-secondary btn-sm" id="collapse-all-variants">{{ __('catalog::catalog.collapse_all', [], 'Collapse all') }}</button>
                                        </div>
                                        <span class="config-attr-muted small" id="variants-count-label">0 {{ __('catalog::catalog.variations', [], 'variations') }}</span>
                                    </div>
                                    <div id="variants-loading" class="text-center py-5">
                                        <div class="spinner-border text-secondary mb-2" role="status" style="width: 2rem; height: 2rem;"><span class="visually-hidden">Loading...</span></div>
                                        <p class="config-attr-muted mb-0">{{ __('catalog::catalog.loading_variations', [], 'Loading variations, please wait...') }}</p>
                                    </div>
                                    <div id="variants-accordion-container" class="mx-auto" style="display: none; max-width: 900px;">
                                        <div class="accordion" id="variants-accordion"></div>
                                        <div class="config-var-bulk-actions mt-3" id="variants-bulk-actions" style="display: none;">
                                            <button type="button" class="btn config-var-btn-danger btn-sm" id="delete-selected-variants">
                                                <i class="ki-duotone ki-trash fs-5"></i> {{ __('catalog::catalog.delete_selected', [], 'Delete Selected') }}
                                            </button>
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
