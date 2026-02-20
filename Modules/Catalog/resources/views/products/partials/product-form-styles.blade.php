{{-- Shared styles for product create/edit forms --}}
@push('styles')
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
</style>
@endpush
