@php
    $product = $product ?? null;
    $slugValue = old('slug', $product?->slug ?? '');
    $metaTitleValue = old('meta_title', $product?->meta_title ?? '');
    $metaDescriptionValue = old('meta_description', $product?->meta_description ?? '');
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#seoSection" aria-expanded="false" aria-controls="seoSection">
            <span class="accordion-title">Search Engine Optimization</span>
            <span class="accordion-edit-icon">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M11.3333 2.00004C11.5084 1.82493 11.7163 1.686 11.9444 1.59129C12.1726 1.49659 12.4163 1.44824 12.6622 1.44824C12.9081 1.44824 13.1518 1.49659 13.38 1.59129C13.6081 1.686 13.816 1.82493 13.9911 2.00004C14.1662 2.17515 14.3051 2.38309 14.3998 2.61122C14.4945 2.83935 14.5429 3.08308 14.5429 3.32893C14.5429 3.57478 14.4945 3.81851 14.3998 4.04664C14.3051 4.27477 14.1662 4.48271 13.9911 4.65782L5.32444 13.3245L1.33333 14.6667L2.67555 10.6756L11.3333 2.00004Z" stroke="#999" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="seoSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container">
                <div class="form-group row">
                    <label for="url_key" class="col-3">URL Key (Slug)</label>
                    <div class="col-9">
                        <input type="text" class="form-control" id="url_key" name="slug" value="{{ $slugValue }}">
                    </div>
                </div>
                <div class="form-group row">
                    <label for="meta_title" class="col-3">Meta Title</label>
                    <div class="col-9">
                        <input type="text" class="form-control" id="meta_title" name="meta_title" value="{{ $metaTitleValue }}">
                    </div>
                </div>
                <div class="form-group row">
                    <label for="meta_description" class="col-3">Meta Description</label>
                    <div class="col-9">
                        <textarea class="form-control" id="meta_description" name="meta_description" rows="3">{{ $metaDescriptionValue }}</textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
