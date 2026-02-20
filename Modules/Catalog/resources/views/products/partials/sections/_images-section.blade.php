<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#imagesSection" aria-expanded="false" aria-controls="imagesSection">
            <span class="accordion-title">Images And Videos</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="imagesSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="form-group row">
                    <label class="col-3">Slike proizvoda</label>
                    <div class="col-9">
                        @include('catalog::products.partials.product-images-upload', ['product' => $product ?? null, 'isEdit' => $isEdit ?? false])
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
