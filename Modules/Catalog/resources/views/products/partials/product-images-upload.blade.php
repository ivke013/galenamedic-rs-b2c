@php
    $isEdit = $isEdit ?? false;
    $product = $product ?? null;
@endphp

<style>
.product-images-upload {
    --upload-accent: #3699FF;
    --upload-bg: #f8f9fa;
    --upload-border: #e9ecef;
    --upload-hover: #e8f4ff;
    --card-shadow: 0 2px 8px rgba(0,0,0,.08);
    --card-shadow-hover: 0 4px 16px rgba(0,0,0,.12);
}
.product-images-upload .upload-zone {
    border: 2px dashed var(--upload-border);
    border-radius: 12px;
    background: var(--upload-bg);
    padding: 2.5rem;
    text-align: center;
    transition: all 0.2s ease;
    cursor: pointer;
}
.product-images-upload .upload-zone:hover,
.product-images-upload .upload-zone.dragover {
    border-color: var(--upload-accent);
    background: var(--upload-hover);
}
.product-images-upload .upload-zone-icon {
    width: 56px;
    height: 56px;
    margin: 0 auto 1rem;
    background: linear-gradient(135deg, var(--upload-accent) 0%, #187de4 100%);
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 1.75rem;
}
.product-images-upload .upload-zone-title {
    font-size: 1.1rem;
    font-weight: 600;
    color: #3f4254;
    margin-bottom: 0.35rem;
}
.product-images-upload .upload-zone-hint {
    font-size: 0.9rem;
    color: #7e8299;
}
.product-images-upload .images-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
    gap: 1rem;
    margin-top: 1.25rem;
}
.product-images-upload .image-card {
    position: relative;
    aspect-ratio: 1;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: var(--card-shadow);
    transition: box-shadow 0.2s ease;
    background: #fff;
}
.product-images-upload .image-card:hover {
    box-shadow: var(--card-shadow-hover);
}
.product-images-upload .image-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.product-images-upload .image-card .card-overlay {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.5);
    opacity: 0;
    transition: opacity 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
}
.product-images-upload .image-card:hover .card-overlay {
    opacity: 1;
}
.product-images-upload .image-card .card-overlay .btn-action {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: none;
    background: #fff;
    color: #3f4254;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}
.product-images-upload .image-card .card-overlay .btn-action:hover {
    background: var(--upload-accent);
    color: #fff;
}
.product-images-upload .image-card .card-overlay .btn-action.btn-danger:hover {
    background: #f64e60;
}
.product-images-upload .image-card .badge-primary {
    position: absolute;
    top: 8px;
    left: 8px;
    background: var(--upload-accent);
    color: #fff;
    font-size: 0.7rem;
    padding: 0.25rem 0.5rem;
    border-radius: 6px;
    font-weight: 600;
}
.product-images-upload .image-card .btn-remove-preview {
    position: absolute;
    top: 8px;
    right: 8px;
    width: 28px;
    height: 28px;
    border-radius: 6px;
    border: none;
    background: rgba(255,255,255,0.95);
    color: #f64e60;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    opacity: 0;
    transition: opacity 0.2s ease;
}
.product-images-upload .image-card:hover .btn-remove-preview {
    opacity: 1;
}
.product-images-upload .image-card .btn-remove-preview:hover {
    background: #f64e60;
    color: #fff;
}
.product-images-upload input[type="file"] {
    position: absolute;
    width: 0;
    height: 0;
    opacity: 0;
}
</style>

<div class="product-images-upload">
    <div class="upload-zone" id="upload-zone" onclick="document.getElementById('product-images').click()">
        <div class="upload-zone-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="17 8 12 3 7 8"/>
                <line x1="12" y1="3" x2="12" y2="15"/>
            </svg>
        </div>
        <div class="upload-zone-title">Dodaj slike proizvoda</div>
        <div class="upload-zone-hint">Prevucite slike ovde ili kliknite da odaberete • JPG, PNG, WebP do 10MB</div>
    </div>
    <input type="file" id="product-images" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">

    <div class="images-grid" id="images-grid">
        @if($isEdit && $product)
            @foreach($product->getMedia('images') as $image)
                <div class="image-card" data-media-id="{{ $image->id }}">
                    <img src="{{ $image->getUrl() }}" alt="">
                    @if($image->getCustomProperty('is_primary'))
                        <span class="badge-primary">Primarna</span>
                    @endif
                    <div class="card-overlay">
                        <button type="button" class="btn-action" onclick="event.stopPropagation(); setPrimaryImage({{ $image->id }})" title="Postavi kao primarnu">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        </button>
                        <button type="button" class="btn-action btn-danger" onclick="event.stopPropagation(); deleteImage({{ $image->id }})" title="Obriši">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="existing_images[]" value="{{ $image->id }}">
                </div>
            @endforeach
        @endif
    </div>
    <div id="image-preview-container" class="images-grid mt-0"></div>
    @if($isEdit)
        <input type="hidden" id="primary_image_id" name="primary_image_id" value="{{ $product ? $product->getMedia('images')->where('custom_properties.is_primary', true)->first()?->id : '' }}">
    @else
        <input type="hidden" id="primary_image_index" name="primary_image_index" value="">
    @endif
</div>
