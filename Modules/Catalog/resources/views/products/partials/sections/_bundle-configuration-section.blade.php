@php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $bundlePricingMode = old('bundle_pricing_mode', $product?->bundle_pricing_mode ?? 'fixed');
    $bundleOptionsData = [];
    if ($isEdit && $product && $product->isBundle()) {
        foreach ($product->bundleOptions as $opt) {
            $title = $opt->title;
            $name = is_array($title) ? (reset($title) ?: '') : (string) $title;
            $selections = [];
            foreach ($opt->selections as $sel) {
                $p = $sel->product;
                $selections[] = [
                    'product_id' => $sel->product_id,
                    'product_name' => $p ? $p->getName() : '',
                    'product_sku' => $p ? $p->sku : '',
                    'qty' => (int) $sel->qty,
                    'price_delta' => (float) ($sel->price_delta ?? 0),
                    'is_default' => (bool) $sel->is_default,
                    'position' => (int) $sel->position,
                ];
            }
            $desc = $opt->description;
            $descStr = is_array($desc) ? ($desc[app()->getLocale()] ?? reset($desc) ?? '') : (string) ($desc ?? '');
            $bundleOptionsData[] = [
                'title' => $name,
                'description' => $descStr,
                'type' => in_array($opt->type, ['checkbox', 'multi'], true) ? 'checkbox' : (in_array($opt->type, ['radio'], true) ? 'radio' : 'select'),
                'required' => (bool) $opt->required,
                'min_selections' => $opt->min_selections,
                'max_selections' => $opt->max_selections,
                'position' => (int) $opt->position,
                'selections' => $selections,
            ];
        }
    }
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#bundleSection" aria-expanded="false" aria-controls="bundleSection">
            <span class="accordion-title">{{ __('catalog::catalog.bundle_configuration', [], 'Bundle Configuration') }}</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="bundleSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="w-100" style="min-width: 0;">
                <div class="mb-4">
                    <label class="form-label">{{ __('catalog::catalog.bundle_pricing_mode', [], 'Pricing mode') }}</label>
                    <select class="form-select" id="bundle_pricing_mode" name="bundle_pricing_mode" style="max-width: 320px;">
                        <option value="fixed" {{ $bundlePricingMode === 'fixed' ? 'selected' : '' }}>{{ __('catalog::catalog.bundle_pricing_fixed', [], 'Fixed (use parent price)') }}</option>
                        <option value="dynamic" {{ $bundlePricingMode === 'dynamic' ? 'selected' : '' }}>{{ __('catalog::catalog.bundle_pricing_dynamic', [], 'Dynamic (sum of selected products)') }}</option>
                    </select>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
                    <h6 class="mb-0">{{ __('catalog::catalog.bundle_options', [], 'Bundle options') }}</h6>
                    <button type="button" class="btn btn-secondary btn-sm" id="bundle-add-option-btn">{{ __('catalog::catalog.bundle_add_option', [], 'Add option') }}</button>
                </div>
                <div id="bundle-options-container" class="border rounded p-3 bg-light w-100" style="min-width: 280px;">
                    <p class="text-muted small mb-0">No options yet. Click "Add option" to add a bundle option, then add products to each option.</p>
                </div>
                <input type="hidden" id="bundle_options" name="bundle_options" value="{{ json_encode($bundleOptionsData) }}">
            </div>
        </div>
    </div>
</div>
<script>
(function() {
    function onBundleAddOptionClick(e) {
        var btn = e.target && (e.target.id === 'bundle-add-option-btn' || (e.target.closest && e.target.closest('#bundle-add-option-btn')));
        if (!btn || !document.getElementById('bundle-options-container')) return;
        if (window.ProductForm && typeof window.ProductForm.addBundleOption === 'function') {
            e.preventDefault();
            window.ProductForm.addBundleOption();
        } else {
            var c = document.getElementById('bundle-options-container');
            if (c && !c.querySelector('.bundle-option-card')) {
                c.insertAdjacentHTML('beforeend', '<p class="text-warning small mt-2">Osvežite stranicu (Ctrl+F5) da učitete najnoviju verziju.</p>');
            }
        }
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() { document.body.addEventListener('click', onBundleAddOptionClick); });
    } else {
        document.body.addEventListener('click', onBundleAddOptionClick);
    }
})();
</script>
