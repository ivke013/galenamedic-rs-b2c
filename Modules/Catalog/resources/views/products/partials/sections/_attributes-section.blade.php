@php
    $product = $product ?? null;
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#attributesSection" aria-expanded="false" aria-controls="attributesSection">
            <span class="accordion-title">{{ __('catalog::catalog.attributes') }}</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="attributesSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div id="attributes-section">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <label for="configurable-attributes">{{ __('catalog::catalog.configurable_attributes', [], 'Configurable Attributes') }}</label>
                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#add-attribute-modal">
                        <i class="ki-duotone ki-plus fs-5"></i> {{ __('catalog::catalog.add_attribute', [], 'Add New Attribute') }}
                    </button>
                </div>
                <p class="text-muted small mb-3">{{ __('catalog::catalog.attributes_help', [], 'Select attributes to create variants (e.g., Size, Color). For conditional attributes, put the parent attribute first.') }}</p>
                <div class="form-group mb-4">
                    <select multiple class="form-control" id="configurable-attributes" size="6" style="min-height: 160px;">
                        <option value="">{{ __('catalog::catalog.loading_attributes') }}</option>
                    </select>
                    <small class="form-text text-muted">{{ __('catalog::catalog.hold_ctrl_select', [], 'Hold Ctrl/Cmd to select multiple attributes') }}</small>
                </div>
                <button type="button" class="btn btn-primary mb-4" id="save-attributes-btn">
                    <i class="ki-duotone ki-check fs-5"></i> {{ __('catalog::catalog.save_attributes', [], 'Save Attributes') }}
                </button>

                <hr class="my-4">

                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0">{{ __('catalog::catalog.product_variants', [], 'Product Variants') }}</h6>
                    <button type="button" class="btn btn-success btn-sm" id="generate-variants-btn" style="display: none;">
                        <i class="ki-duotone ki-plus fs-5"></i> {{ __('catalog::catalog.generate_variants', [], 'Generate Variants') }}
                    </button>
                </div>
                <div id="variants-section">
                    <div id="variants-loading" class="text-center py-4">
                        <div class="spinner-border spinner-border-sm" role="status"><span class="visually-hidden">Loading...</span></div>
                    </div>
                    <div id="variants-table-container" class="table-responsive" style="display: none;">
                        <table class="table table-bordered table-striped" id="variants-table">
                            <thead>
                                <tr>
                                    <th width="50"><input type="checkbox" id="select-all-variants"></th>
                                    <th width="60">{{ __('catalog::catalog.image', [], 'Image') }}</th>
                                    <th>SKU</th>
                                    <th id="variant-attributes-header">{{ __('catalog::catalog.attributes', [], 'Attributes') }}</th>
                                    <th>{{ __('catalog::catalog.price', [], 'Price') }}</th>
                                    <th>{{ __('catalog::catalog.quantity', [], 'Qty') }}</th>
                                    <th>{{ __('catalog::catalog.status', [], 'Status') }}</th>
                                    <th width="150">{{ __('catalog::catalog.actions', [], 'Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody id="variants-tbody">
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">{{ __('catalog::catalog.no_variants_help', [], 'No variants found. Select attributes and click "Generate Variants".') }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <div class="mt-3" id="variants-bulk-actions" style="display: none;">
                            <button type="button" class="btn btn-danger btn-sm" id="delete-selected-variants">
                                <i class="ki-duotone ki-trash fs-5"></i> {{ __('catalog::catalog.delete_selected', [], 'Delete Selected') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Attribute Modal -->
<div class="modal fade" id="add-attribute-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('catalog::catalog.add_new_attribute', [], 'Add New Attribute') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="add-attribute-form">
                    <div class="form-group mb-3">
                        <label for="new-attribute-name">{{ __('catalog::catalog.attribute_name', [], 'Attribute Name') }} *</label>
                        <input type="text" class="form-control" id="new-attribute-name" name="name" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="new-attribute-type">{{ __('catalog::catalog.type', [], 'Type') }} *</label>
                        <select class="form-select" id="new-attribute-type" name="type" required>
                            <option value="select" selected>{{ __('catalog::catalog.type_select') }}</option>
                            <option value="text">{{ __('catalog::catalog.type_text') }}</option>
                            <option value="number">{{ __('catalog::catalog.type_number') }}</option>
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_filterable" id="new-attribute-filterable" value="1">
                        <label class="form-check-label" for="new-attribute-filterable">{{ __('catalog::catalog.is_filterable', [], 'Is Filterable') }}</label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('catalog::catalog.cancel', [], 'Cancel') }}</button>
                <button type="button" class="btn btn-primary" id="save-new-attribute-btn">{{ __('catalog::catalog.save_attribute', [], 'Save Attribute') }}</button>
            </div>
        </div>
    </div>
</div>

<!-- Variant Edit Modal -->
<div class="modal fade" id="variant-edit-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('catalog::catalog.edit_variant', [], 'Edit Variant') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="variant-edit-form">
                    <input type="hidden" id="variant-id" name="variant_id">
                    <input type="hidden" id="variant-media-id" name="media_id" value="">
                    <div class="form-group mb-3">
                        <label>{{ __('catalog::catalog.variant_image', [], 'Variant Image') }}</label>
                        <div class="d-flex align-items-center gap-2">
                            <div id="variant-image-preview" class="border rounded p-1" style="width:60px;height:60px;background:#f5f5f5;display:flex;align-items:center;justify-content:center;color:#999;font-size:0.9rem;">—</div>
                            <div>
                                <button type="button" class="btn btn-sm btn-outline-primary" id="variant-select-image-btn">
                                    <i class="ki-duotone ki-picture fs-5"></i> {{ __('catalog::catalog.select_image', [], 'Select Image') }}
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="variant-remove-image-btn">{{ __('catalog::catalog.remove', [], 'Remove') }}</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label for="variant-sku">SKU *</label>
                        <input type="text" class="form-control" id="variant-sku" name="sku" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="variant-price">{{ __('catalog::catalog.price', [], 'Price') }} *</label>
                        <input type="number" class="form-control" id="variant-price" name="price" step="0.01" min="0" required>
                    </div>
                    <div class="form-group mb-3">
                        <label for="variant-status">{{ __('catalog::catalog.status', [], 'Status') }}</label>
                        <select class="form-select" id="variant-status" name="status">
                            <option value="active">{{ __('catalog::catalog.active', [], 'Active') }}</option>
                            <option value="inactive">{{ __('catalog::catalog.inactive', [], 'Inactive') }}</option>
                            <option value="draft">{{ __('catalog::catalog.draft', [], 'Draft') }}</option>
                        </select>
                    </div>
                    <div id="variant-attributes-fields"></div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('catalog::catalog.cancel', [], 'Cancel') }}</button>
                <button type="button" class="btn btn-primary" id="save-variant-btn">{{ __('catalog::catalog.save_variant', [], 'Save Variant') }}</button>
            </div>
        </div>
    </div>
</div>
