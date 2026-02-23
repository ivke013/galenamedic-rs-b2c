{{-- Brand show accordion styles (reuse product accordion look) --}}
@push('styles')
<style>
/* Page actions bar */
.page-main-actions {
    background: #f8f8f8;
    border-bottom: 1px solid #e3e3e3;
    border-top: 1px solid #e3e3e3;
    padding: 1.5rem;
    margin: 0 0 1rem 0;
    position: relative;
    z-index: 100;
}
.page-actions { display: flex; justify-content: flex-end; align-items: center; gap: 1rem; }
.page-actions-buttons { display: flex; gap: 0.8rem; align-items: center; }

.brand-accordion { width: 100%; background: #fff; }
.brand-accordion .accordion { border: none; }
.brand-accordion .accordion-item { border: none; border-bottom: 1px solid #e3e3e3; background: #fff; }
.brand-accordion .accordion-item:last-child { border-bottom: none; }
.brand-accordion .accordion-header { margin: 0; }
.brand-accordion .accordion-button::after { display: none; }
.brand-accordion .accordion-button {
    background: #fff; border: none; padding: 1rem 1.5rem; font-size: 1.4rem; font-weight: 400;
    color: #303030; box-shadow: none; display: flex; align-items: center; justify-content: space-between;
    width: 100%; text-align: left; position: relative;
}
.brand-accordion .accordion-button:not(.collapsed) { background: #fff; color: #303030; box-shadow: none; }
.brand-accordion .accordion-button:focus { box-shadow: none; border: none; outline: none; }
.brand-accordion .accordion-title { flex: 1; font-size: 1.4rem; font-weight: 400; color: #303030; }
.brand-accordion .accordion-icon {
    width: 2.4rem; height: 2.4rem; border-radius: 50%; background: #f5f5f5;
    display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: transform 0.3s ease;
}
.brand-accordion .accordion-button:not(.collapsed) .accordion-icon { transform: rotate(180deg); }
.brand-accordion .accordion-icon i { color: #303030; font-size: 1.2rem; }
.brand-accordion .accordion-collapse { border: none; }
.brand-accordion .accordion-body { padding: 2rem 1.5rem; background: #fff; }
.brand-show-products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 1rem; }
.brand-show-product-card {
    display: flex; gap: 1rem; align-items: center; padding: 1rem;
    background: #f9f9f9; border: 1px solid #e3e3e3; border-radius: 8px; transition: border-color 0.2s;
}
.brand-show-product-card:hover { border-color: #c5c5c5; }
.brand-show-product-card .product-thumb {
    flex-shrink: 0; width: 64px; height: 64px; border-radius: 6px; overflow: hidden; background: #fff;
}
.brand-show-product-card .product-thumb img { width: 100%; height: 100%; object-fit: contain; }
.brand-show-product-card .product-info { flex: 1; min-width: 0; }
.brand-show-product-card .product-name { font-weight: 600; color: #303030; margin-bottom: 0.25rem; }
.brand-show-product-card .product-sku { font-size: 0.85rem; color: #6c757d; }
.brand-show-product-card .product-price { font-weight: 600; color: #009ef7; margin-top: 0.5rem; }
.brand-show-product-card .product-actions { flex-shrink: 0; }

/* Admin data grid (products table) */
.admin__data-grid-header-row { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 1rem; }
.admin__form-field { margin-bottom: 0; }
.admin__form-field-label { display: block; font-size: 1.1rem; color: #303030; margin-bottom: 0.25rem; }
.admin__control-text { padding: 0.5rem 0.75rem; border: 1px solid #adadad; border-radius: 0.3rem; font-size: 1.1rem; width: 100%; }
.admin__control-support-text { font-size: 1rem; color: #666; }
</style>
@endpush
