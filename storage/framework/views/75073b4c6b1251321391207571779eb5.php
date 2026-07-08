
<?php $__env->startPush('styles'); ?>
<style>
/* Layout & overflow */
#kt_wrapper,
#kt_content,
#kt_post,
#kt_content_container {
    overflow-x: visible !important;
}
#kt_header,
.toolbar,
header {
    z-index: 1000 !important;
}

/* Page actions bar */
.page-main-actions {
    background: #f8f8f8;
    border-bottom: 1px solid #e3e3e3;
    border-top: 1px solid #e3e3e3;
    padding: 1.5rem;
    margin: 0 0 1rem 0;
    transition: all 0.3s ease;
    position: relative;
    z-index: 100;
}
@media (max-width: 768px) {
    .page-main-actions {
        margin: -1.5rem -1rem 1rem -1rem;
        padding: 0.8rem;
    }
}
.page-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 1rem;
}
.page-actions-buttons {
    display: flex;
    gap: 0.8rem;
    align-items: center;
}

fieldset {
    border: none;
    padding: 0;
    margin: 0;
}

/* Form base */
.form-group {
    margin-bottom: 1.5rem;
}
.form-group label {
    font-size: 1.1rem;
    font-weight: 700 !important;
    line-height: 3.2rem;
    padding: 0;
    white-space: nowrap;
    color: #000;
    margin: 0;
    text-align: right;
    cursor: pointer;
}
.form-group label .required,
.form-group label span.required { color: red; }
.form-group label .required::after,
.form-group label span.required::after {
    content: none !important;
    display: none !important;
}

/* Actions split & dropdown (create form) */
.actions-split {
    position: relative;
    display: inline-flex;
    align-items: stretch;
    border-radius: 0;
    overflow: visible;
    z-index: 999;
}
.action-default.primary,
.btn-primary,
.btn.btn-primary,
button.primary,
button.btn-primary {
    background-color: #eb5202 !important;
    border-color: #eb5202 !important;
    color: #fff !important;
    text-shadow: 1px 1px 0 rgba(0, 0, 0, 0.25) !important;
    letter-spacing: .025em !important;
    padding: .6rem 1em .6rem !important;
    border: 1px solid !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
    line-height: 1.36 !important;
    text-align: center !important;
    cursor: pointer;
    text-decoration: none;
    transition: background 0.2s, border-color 0.2s;
}
.action-toggle.primary { background-color: #eb5202 !important; border-color: #eb5202 !important; color: #fff !important; padding: .6rem 1em .6rem !important; border: 1px solid !important; border-radius: 0 !important; font-weight: 600 !important; }
.action-default.primary { display: inline-flex; align-items: center; gap: 0.4rem; border-right: 1px solid rgba(255,255,255,0.2); }
.action-default.primary:hover,
button.primary:hover { background-color: #d04a02 !important; border-color: #d04a02 !important; color: #fff !important; }
.action-toggle.primary:hover { background-color: #d04a02 !important; border-color: #d04a02 !important; }
.action-toggle {
    background: #eb5202;
    border: 1px solid #eb5202;
    color: #fff;
    padding: .6rem 1em .6rem;
    font-size: 1.1rem;
    border-left: 1px solid rgba(255,255,255,0.2);
    border-radius: 0;
    cursor: pointer;
    margin: 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 2.5rem;
    width: 2.5rem;
    transition: transform 0.2s, background 0.2s;
    font-weight: 600;
}
.action-toggle:hover { background: #d04a02; border-color: #d04a02; }
.action-toggle::after { content: '▼'; font-size: 0.8rem; transition: transform 0.2s; }
.actions-split.show .action-toggle::after { transform: rotate(180deg); }
.dropdown-menu {
    position: absolute;
    top: 100%;
    right: 0;
    left: auto;
    z-index: 1000;
    display: none;
    min-width: 20rem;
    padding: 0.5rem 0;
    margin: 0.2rem 0 0;
    background: #fff;
    border: 1px solid #adadad;
    border-radius: 0.3rem;
    box-shadow: 0 3px 3px rgba(0,0,0,0.15);
}
.actions-split:hover .dropdown-menu,
.actions-split.show .dropdown-menu { display: block !important; }
.dropdown-menu li { list-style: none; }
.dropdown-menu .item {
    display: block;
    padding: 0.6rem 1.2rem;
    color: #303030;
    text-decoration: none;
    font-size: 1.1rem;
    cursor: pointer;
}
.dropdown-menu .item:hover { background: #e8f4f8; }
.dropdown-menu .dropdown-submenu-header {
    padding: 0.45rem 1.2rem 0.25rem;
    font-size: 0.85rem;
    font-weight: 700;
    color: #666;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    cursor: default;
}
.dropdown-menu .dropdown-submenu-header:hover { background: transparent; }
.dropdown-menu .dropdown-divider {
    height: 0;
    margin: 0.35rem 0;
    border-top: 1px solid #e3e3e3;
    padding: 0;
    list-style: none;
}

/* Save split on edit (secondary style) */
.actions-split.save .action-secondary-save {
    background: #fff !important;
    border: 1px solid #adadad !important;
    color: #514943 !important;
    text-shadow: none !important;
    font-weight: 600 !important;
}
.actions-split.save .action-secondary-save:hover {
    background: #f5f5f5 !important;
    border-color: #878787 !important;
    color: #303030 !important;
}
.actions-split.save .action-toggle.action-secondary-save::after { color: #514943; }

/* Back button */
.action.back {
    background: transparent !important;
    border: none !important;
    color: #303030 !important;
    padding: .6rem 1em .6rem 0 !important;
    font-weight: 400 !important;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
}
.action.back::before { content: "←"; font-size: 1.2rem; }
.action.back:hover { color: #eb5202 !important; background: transparent !important; }

/* Secondary button */
.action-secondary,
.action.scalable.action-secondary {
    background-color: #514943 !important;
    border: none !important;
    color: #fff !important;
    padding: .6rem 1em .6rem !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
    cursor: pointer;
}
.action-secondary:hover { background-color: #3d3d3d !important; color: #fff !important; }

/* Primary Save button (edit form - single button) */
.action.scalable.primary {
    background-color: #eb5202 !important;
    border-color: #eb5202 !important;
    color: #fff !important;
    padding: .6rem 1em .6rem !important;
    border-radius: 0 !important;
    font-weight: 600 !important;
}
.action.scalable.primary:hover { background-color: #d04a02 !important; border-color: #d04a02 !important; }

/* SEO length progress bars */
.seo-progress-wrap {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    font-size: 0.85rem;
    color: #6c757d;
}
.seo-progress-bar {
    flex: 1;
    height: 6px;
    background: #e9ecef;
    border-radius: 3px;
    overflow: hidden;
}
.seo-progress-fill {
    height: 100%;
    transition: width 0.2s, background-color 0.2s;
}
.seo-progress-wrap.seo-optimal .seo-progress-fill { background: #198754; }
.seo-progress-wrap.seo-warning .seo-progress-fill { background: #fd7e14; }
.seo-progress-wrap.seo-over .seo-progress-fill { background: #dc3545; }

/* SERP preview */
.seo-serp-preview { padding: 1rem; border: 1px solid #e9ecef; border-radius: 8px; background: #f8f9fa; }
.seo-serp-preview.seo-serp-desktop { max-width: 600px; }
.seo-serp-preview.seo-serp-mobile { max-width: 384px; }
.seo-serp-url { color: #202124; font-size: 0.875rem; margin-bottom: 0.25rem; }
.seo-serp-title { color: #1a0dab; font-size: 1.25rem; cursor: pointer; margin-bottom: 0.25rem; }
.seo-serp-title:hover { text-decoration: underline; }
.seo-serp-desc { color: #4d5156; font-size: 0.875rem; line-height: 1.4; }

/* Product Accordion */
.product-accordion { width: 100%; background: #fff; }
.product-accordion .accordion { border: none; }
.product-accordion .accordion-item { border: none; border-bottom: 1px solid #e3e3e3; background: #fff; }
.product-accordion .accordion-item:last-child { border-bottom: none; }
.product-accordion .accordion-header { margin: 0; }
.product-accordion .accordion-button::after { display: none; }
.product-accordion .accordion-button {
    background: #fff; border: none; padding: 1rem 1.5rem; font-size: 1.4rem; font-weight: 400;
    color: #303030; box-shadow: none; display: flex; align-items: center; justify-content: space-between;
    width: 100%; text-align: left; position: relative;
}
.product-accordion .accordion-button:not(.collapsed) { background: #fff; color: #303030; box-shadow: none; }
.product-accordion .accordion-button:focus { box-shadow: none; border: none; outline: none; }
.product-accordion .accordion-title { flex: 1; font-size: 1.4rem; font-weight: 400; color: #303030; }
.product-accordion .accordion-edit-icon { margin-right: 1rem; display: inline-flex; align-items: center; cursor: pointer; opacity: 0.6; transition: opacity 0.2s; }
.product-accordion .accordion-edit-icon:hover { opacity: 1; }
.product-accordion .accordion-icon {
    width: 2.4rem; height: 2.4rem; border-radius: 50%; background: #f5f5f5;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: transform 0.3s ease;
}
.product-accordion .accordion-button:not(.collapsed) .accordion-icon { transform: rotate(180deg); }
.product-accordion .accordion-icon i { color: #303030; font-size: 1.2rem; }
.product-accordion .accordion-collapse { border: none; }
.product-accordion .accordion-body { padding: 0; background: #fff; }

/* Variations Accordion – enterprise UI (same style as Attributes) */
.config-variations-accordion-item .accordion-header { margin: 0; }
.config-variations-accordion-item .accordion-button {
    background: #F8FAFC !important;
    border: none;
    padding: 1rem 1.5rem;
    font-size: 1.4rem;
    font-weight: 400;
    color: #303030;
    box-shadow: none;
    border-left: 4px solid transparent;
    transition: background 0.15s, border-color 0.15s;
}
.config-variations-accordion-item .accordion-button:hover { background: #F1F5F9 !important; }
.config-variations-accordion-item .accordion-button:not(.collapsed) {
    background: #EEF4FF !important;
    border-left-color: #2563EB;
}
.config-variations-accordion-item .accordion-button:focus { box-shadow: none; outline: none; }
.config-variations-accordion-item .config-var-header-icon { color: #64748B; }
.config-variations-accordion-item .config-var-badge {
    background: #DBEAFE;
    color: #1D4ED8;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.2rem 0.5rem;
    border-radius: 6px;
    min-width: 1.5rem;
    text-align: center;
}
.config-variations-accordion-item .accordion-icon { transition: transform 0.2s; }
.config-variations-accordion-item .accordion-button:not(.collapsed) .accordion-icon { transform: rotate(180deg); }

/* Variations panel – card body */
.config-variations-panel { max-width: 900px; }
.config-var-card {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 10px;
    padding: 16px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
}

/* Nested variant accordion items */
#variants-accordion .config-var-item {
    border: 1px solid #E5E7EB;
    margin-bottom: 0.5rem;
    border-radius: 8px;
    overflow: hidden;
}
#variants-accordion .config-var-item:last-of-type { margin-bottom: 0; }
#variants-accordion .config-var-item .accordion-button {
    background: #F8FAFC !important;
    color: #0F172A !important;
    border: none;
}
#variants-accordion .config-var-item .accordion-button:hover { background: #F1F5F9 !important; }
#variants-accordion .config-var-item .accordion-button:not(.collapsed) {
    background: #EEF4FF !important;
    border-left: 3px solid #2563EB;
}
#variants-accordion .config-var-item .accordion-button::after { display: none; }
.config-var-id { font-weight: 600; color: #0F172A; font-size: 14px; }
.config-var-chips-inline .config-attr-chip { max-width: 8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.config-var-chevron { transition: transform 0.2s; }
#variants-accordion .config-var-item .accordion-collapse.show .config-var-chevron { transform: rotate(180deg); }
.config-var-actions .variant-delete-btn {
    color: #DC2626 !important;
    font-size: 0.875rem;
}
.config-var-actions .variant-delete-btn:hover { color: #B91C1C !important; text-decoration: underline; }
.config-var-btn-danger {
    background: transparent !important;
    color: #DC2626 !important;
    border: 1px solid #DC2626 !important;
}
.config-var-btn-danger:hover { background: #FEE2E2 !important; color: #B91C1C !important; }

#productVariantsSection .accordion-body { padding: 2rem 1.5rem !important; }
.config-var-form-body { background: #F8FAFC !important; }

/* Configurable Attributes Accordion – enterprise UI */
.config-attributes-accordion-item .accordion-header { margin: 0; }
.config-attributes-accordion-item .accordion-button {
    background: #F8FAFC !important;
    border: none;
    padding: 1rem 1.5rem;
    font-size: 1.4rem;
    font-weight: 400;
    color: #303030;
    box-shadow: none;
    border-left: 4px solid transparent;
    transition: background 0.15s, border-color 0.15s;
}
.config-attributes-accordion-item .accordion-button:hover { background: #F1F5F9 !important; }
.config-attributes-accordion-item .accordion-button:not(.collapsed) {
    background: #EEF4FF !important;
    border-left-color: #2563EB;
}
.config-attributes-accordion-item .accordion-button:focus { box-shadow: none; outline: none; }
.config-attributes-accordion-item .config-attr-header-icon { color: #64748B; }
.config-attributes-accordion-item .config-attr-badge {
    background: #DBEAFE;
    color: #1D4ED8;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.2rem 0.5rem;
    border-radius: 6px;
    min-width: 1.5rem;
    text-align: center;
}
.config-attributes-accordion-item .accordion-icon { transition: transform 0.2s; }
.config-attributes-accordion-item .accordion-button:not(.collapsed) .accordion-icon { transform: rotate(180deg); }

/* Configurable attributes panel – card body */
.configurable-attributes-panel { max-width: 680px; }
.config-attr-card {
    background: #FFFFFF;
    border: 1px solid #E5E7EB;
    border-radius: 10px;
    padding: 16px;
    box-shadow: 0 1px 2px rgba(0,0,0,0.04);
}
.config-attr-help { color: #64748B !important; font-size: 0.875rem; }
.config-attr-toolbar { padding: 0; }
.config-attr-muted { color: #64748B !important; }

/* Button hierarchy */
.config-attr-btn-primary {
    background: #2563EB !important;
    color: #fff !important;
    border: none !important;
    font-weight: 500;
}
.config-attr-btn-primary:hover { background: #1D4ED8 !important; color: #fff !important; }
.config-attr-btn-secondary {
    background: #E5E7EB !important;
    color: #1F2937 !important;
    border: none !important;
}
.config-attr-btn-secondary:hover { background: #D1D5DB !important; color: #1F2937 !important; }
.config-attr-btn-save {
    background: #16A34A !important;
    color: #fff !important;
    border: none !important;
    font-weight: 500;
}
.config-attr-btn-save:hover { background: #15803D !important; color: #fff !important; }
.config-attr-link-muted { color: #64748B !important; }
.config-attr-link-muted:hover { color: #334155 !important; }

/* Sticky footer */
.config-attr-footer-sticky {
    position: sticky;
    bottom: 0;
    background: #FFFFFF;
    border-top: 1px solid #E5E7EB;
    padding: 12px 0;
    margin-top: 16px;
}

/* Attributes list */
.config-attr-list .config-attr-item {
    transition: box-shadow 0.2s;
    min-height: 52px;
    background: #FFFFFF !important;
    border: 1px solid #E5E7EB !important;
    border-radius: 8px;
    margin-bottom: 0.75rem !important;
    overflow: hidden;
}
.config-attr-list .config-attr-item:hover { box-shadow: 0 1px 4px rgba(0,0,0,0.06); }
.config-attr-drag {
    min-width: 44px;
    background: #F8FAFC !important;
    border-color: #E5E7EB !important;
    display: flex;
    align-items: center;
    justify-content: center;
}
.config-attr-item-header {
    cursor: pointer;
    padding: 0.75rem 1rem !important;
    min-height: 52px;
    align-items: center;
}
.config-attr-item-header:hover { background: #F8FAFC !important; }
.config-attr-title {
    font-weight: 700;
    font-size: 15px;
    color: #0F172A;
}
.config-attr-chips-inline .config-attr-chip { max-width: 8rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.config-attr-chevron { transition: transform 0.2s; }
.config-attr-list .config-attr-item .collapse.show .config-attr-chevron { transform: rotate(180deg); }

/* Values body & chips */
.config-attr-values-body { background: #F8FAFC !important; }
.config-attr-values-label { font-weight: 600; }
.config-attr-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    background: #F1F5F9;
    color: #334155;
    font-size: 0.8125rem;
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    transition: background 0.15s;
}
.config-attr-chip:hover { background: #E2E8F0; }
.config-attr-chip-removable { padding-right: 0.35rem; }
.config-attr-chip-remove {
    opacity: 0;
    font-size: 0.7rem;
    margin-left: 0.15rem;
    transition: opacity 0.15s;
}
.config-attr-chip-removable:hover .config-attr-chip-remove { opacity: 0.7; }

/* Remove button – danger */
.config-attr-actions-cell .attr-remove-btn {
    color: #DC2626 !important;
    font-size: 0.875rem;
    text-decoration: none;
}
.config-attr-actions-cell .attr-remove-btn:hover {
    color: #B91C1C !important;
    text-decoration: underline;
}

.config-attr-list .ki-down { transition: transform 0.2s; }
.config-attr-empty {
    padding: 2.5rem 1.5rem !important;
    background: #F8FAFC;
    border: 1px solid #E5E7EB;
}

#configurableAttributesSection .accordion-body { padding: 2rem 1.5rem !important; }

.product-accordion .accordion-body .container,
.product-accordion .accordion-body .container-fluid { padding: 2rem 1.5rem; }

/* Content Section */
#contentSection.accordion-collapse.show { overflow: visible !important; }
#contentSection .accordion-body { padding: 2rem 1.5rem; overflow: visible !important; display: block !important; }
#contentSection { overflow: visible !important; }
#contentSection .description-editor-row,
#contentSection .short-description-editor-row { display: flex !important; flex-wrap: wrap; width: 100%; margin-left: 0; margin-right: 0; }
#contentSection .description-editor-row { margin-bottom: 1rem; }
#contentSection .note-editor, #contentSection .note-editing-area { min-height: 250px !important; }
#contentSection .short-description-editor-row .note-editor,
#contentSection .short-description-editor-row .note-editing-area { min-height: 120px !important; }
#contentSection .ql-toolbar.ql-snow { flex-wrap: wrap; white-space: normal; }
#contentSection .form-group.row > .col-9 { min-width: 20rem; }
#contentSection .description-editor-row + .short-description-editor-row { margin-top: 3rem !important; padding-top: 0 !important; border: none !important; }

/* Toggle switch */
.form-switch .form-check-input:checked { background-color: #28a745 !important; border-color: #28a745 !important; }
.form-switch .form-check-input:focus { border-color: #28a745; outline: 0; box-shadow: 0 0 0 0.25rem rgba(40, 167, 69, 0.25); }

/* Category dropdown */
.category-select-wrapper { position: relative; }
.category-dropdown-menu { box-shadow: 0 2px 8px rgba(0,0,0,0.15); border: 1px solid #ddd; display: none; }
.category-dropdown-menu.show { display: block; }
.category-item { transition: background-color 0.2s; }
.category-item:hover { background-color: #f5f5f5; }
.category-item.highlighted { background-color: #e8e8e8; }
.category-checkbox { cursor: pointer; }
.category-name { user-select: none; }
.category-chevron { transition: transform 0.2s; }
.category-children { margin-left: 0; }
.category-parent-select-wrapper { position: relative; }
.category-parent-dropdown-menu { box-shadow: 0 2px 8px rgba(0,0,0,0.15); border: 1px solid #ddd; }
.category-parent-dropdown-menu.show { display: block !important; }
.category-parent-item { transition: background-color 0.2s; }
.category-parent-item:hover { background-color: #f5f5f5; }
.category-parent-item.highlighted { background-color: #e8e8e8; }
.category-parent-radio { cursor: pointer; }
.category-parent-name { user-select: none; }
.category-parent-chevron { transition: transform 0.2s; }
.category-parent-children { margin-left: 0; }

/* Country dropdown */
.country-dropdown-menu { box-shadow: 0 2px 8px rgba(0,0,0,0.15); border: 1px solid #ddd; }
.country-dropdown-menu.show { display: block !important; }
.country-item { transition: background-color 0.2s; }
.country-item:hover { background-color: #f5f5f5; }
.country-item.selected { background-color: #e8e8e8; }
.country-name { user-select: none; }

/* Product History / Revisions */
.revision-diff {
    font-size: 0.85em;
    line-height: 1.4;
}
.revision-diff .text-danger { text-decoration: line-through; }
.revision-diff .text-success { font-weight: 500; }

/* Revision content preview modal */
.revision-content-preview {
    word-wrap: break-word;
    word-break: break-word;
}
.revision-content-preview img { max-width: 100%; height: auto; }
</style>
<?php $__env->stopPush(); ?>
<?php /**PATH D:\Radni\B2C-main\Modules/Catalog\resources/views/products/partials/product-form-styles.blade.php ENDPATH**/ ?>