@php
    $product = $product ?? null;
    $isEdit = $isEdit ?? false;
    $descriptionValue = old('description', $product?->description ?? '');
    $shortDescriptionValue = old('short_description', $product?->short_description ?? '');
@endphp
<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#contentSection" aria-expanded="false" aria-controls="contentSection">
            <span class="accordion-title">Content</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="contentSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="row description-editor-row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="description" class="col-3">Description</label>
                        <div class="col-9">
                            <div class="rich-editor-wrapper">
                                <div class="editor-mode-tabs mb-2">
                                    <button type="button" class="btn btn-sm btn-light-primary editor-tab active" data-mode="visual" data-target="description">Visual</button>
                                    <button type="button" class="btn btn-sm btn-light editor-tab" data-mode="html" data-target="description">HTML</button>
                                </div>
                                <div id="description-visual-wrap">
                                    <div id="description-editor" style="min-height: 250px;"></div>
                                </div>
                                <div id="description-html-wrap" class="d-none">
                                    <textarea id="description-html-source" class="form-control font-monospace" rows="12" placeholder="Paste or edit HTML here (tables, etc.)">{{ $descriptionValue }}</textarea>
                                </div>
                            </div>
                            <textarea id="description" name="description" style="display: none;">{{ $descriptionValue }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row short-description-editor-row">
                <div class="col-12">
                    <div class="form-group row">
                        <label for="short_description" class="col-3">Short Description</label>
                        <div class="col-9">
                            <div class="rich-editor-wrapper">
                                <div class="editor-mode-tabs mb-2">
                                    <button type="button" class="btn btn-sm btn-light-primary editor-tab active" data-mode="visual" data-target="short_description">Visual</button>
                                    <button type="button" class="btn btn-sm btn-light editor-tab" data-mode="html" data-target="short_description">HTML</button>
                                </div>
                                <div id="short-description-visual-wrap">
                                    <div id="short-description-editor" style="min-height: 150px;"></div>
                                </div>
                                <div id="short-description-html-wrap" class="d-none">
                                    <textarea id="short-description-html-source" class="form-control font-monospace" rows="6" placeholder="Paste or edit HTML here">{{ $shortDescriptionValue }}</textarea>
                                </div>
                            </div>
                            <textarea id="short_description" name="short_description" style="display: none;">{{ $shortDescriptionValue }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
