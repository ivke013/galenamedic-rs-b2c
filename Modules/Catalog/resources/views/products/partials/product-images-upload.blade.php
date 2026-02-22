@php
    $isEdit = $isEdit ?? false;
    $product = $product ?? null;
@endphp
@push('styles')
<link href="{{ asset('modules/catalog/css/product-images-upload.css') }}" rel="stylesheet" type="text/css">
@endpush

<div class="product-images-upload">
    <div class="product-images-grid" id="product-images-grid">
        <div class="upload-cube" id="upload-zone" onclick="document.getElementById('product-images').click()" role="button" tabindex="0">
            <div class="upload-cube-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                    <polyline points="17 8 12 3 7 8"/>
                    <line x1="12" y1="3" x2="12" y2="15"/>
                </svg>
            </div>
            <span class="upload-cube-label">{{ __('catalog::catalog.upload_images', [], 'Upload') }}</span>
            <span class="upload-cube-hint">JPG, PNG, WebP</span>
        </div>
        <button type="button" class="picker-cube" id="btn-product-select-gallery">
            <div class="picker-cube-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
                    <circle cx="8.5" cy="8.5" r="1.5"/>
                    <polyline points="21 15 16 10 5 21"/>
                </svg>
            </div>
            <span class="picker-cube-label">{{ __('catalog::catalog.select_from_gallery') }}</span>
        </button>
        <div id="images-grid" class="images-grid-inline" style="display: contents;">
        @if($isEdit && $product)
            @foreach($product->getMedia('images') as $image)
                <div class="image-card" data-media-id="{{ $image->id }}">
                    <img src="{{ $image->getUrl() }}" alt="">
                    @if($image->getCustomProperty('is_primary'))
                        <span class="badge-primary">Primarna</span>
                    @endif
                    <div class="card-overlay">
                        <button type="button" class="btn-action" onclick="event.stopPropagation(); ProductForm && ProductForm.setPrimaryImage({{ $image->id }})" title="Postavi kao primarnu">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                        </button>
                        <button type="button" class="btn-action btn-danger" onclick="event.stopPropagation(); ProductForm && ProductForm.deleteImage({{ $image->id }})" title="Obriši">
                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                        </button>
                    </div>
                    <input type="hidden" name="existing_images[]" value="{{ $image->id }}">
                </div>
            @endforeach
        @endif
        </div>
        <div id="image-preview-container" style="display: contents;"></div>
    </div>
    <input type="file" id="product-images" name="images[]" multiple accept="image/jpeg,image/png,image/webp,image/gif">
    <input type="hidden" name="gallery_media_ids" id="gallery_media_ids" value="">
    @if($isEdit)
        <input type="hidden" id="primary_image_id" name="primary_image_id" value="{{ $product ? $product->getMedia('images')->where('custom_properties.is_primary', true)->first()?->id : '' }}">
    @else
        <input type="hidden" id="primary_image_index" name="primary_image_index" value="">
    @endif
</div>
