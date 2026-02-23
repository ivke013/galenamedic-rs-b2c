<div class="accordion-item">
    <div class="accordion-header">
        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#imagesSection" aria-expanded="false" aria-controls="imagesSection">
            <span class="accordion-title">Images And Videos</span>
            <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
        </button>
    </div>
    <div id="imagesSection" class="accordion-collapse collapse" data-bs-parent="#productAccordion">
        <div class="accordion-body">
            <div class="container-fluid">
                <div class="row g-4">
                    <div class="col-lg-7">
                        <div class="form-group">
                            <label>{{ __('catalog::catalog.product_images', [], 'Product Images') }}</label>
                            @include('catalog::products.partials.product-images-upload', ['product' => $product ?? null, 'isEdit' => $isEdit ?? false])
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="form-group">
                            <label>{{ __('catalog::catalog.product_videos', [], 'Product Videos') }}</label>
                            <div class="product-videos-wrapper border rounded p-3 bg-light">
                                <div class="d-flex justify-content-end mb-3">
                                    <button type="button" class="btn btn-primary btn-sm" id="btn-add-video">
                                        <i class="ki-duotone ki-plus fs-5"></i>
                                        {{ __('catalog::catalog.add_video', [], 'Add Video') }}
                                    </button>
                                </div>
                                <div id="product-videos-list" class="product-videos-list">
                                    @if(isset($product) && $product && $product->videos->isNotEmpty())
                                        @foreach($product->videos as $video)
                                            <div class="video-card mb-2 p-2 border rounded bg-white" data-video-id="{{ $video->id }}">
                                                <div class="d-flex gap-2 align-items-start">
                                                    <div class="video-thumb flex-shrink-0" style="width: 80px; height: 45px; background: #e9ecef; border-radius: 4px; overflow: hidden;">
                                                        @if($video->preview_path)
                                                            <img src="{{ $video->preview_url }}" alt="" style="width: 100%; height: 100%; object-fit: cover;">
                                                        @else
                                                            <div class="d-flex align-items-center justify-content-center h-100 text-muted"><i class="ki-duotone ki-video fs-4"></i></div>
                                                        @endif
                                                    </div>
                                                    <div class="flex-grow-1 min-w-0">
                                                        <div class="fw-semibold text-truncate" title="{{ $video->title }}">{{ $video->title ?: 'Video' }}</div>
                                                        <div class="small text-muted text-truncate">{{ $video->url }}</div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-icon btn-light-danger flex-shrink-0 btn-remove-video" data-video-id="{{ $video->id }}" title="{{ __('catalog::catalog.remove', [], 'Remove') }}">
                                                        <i class="ki-duotone ki-trash fs-5"></i>
                                                    </button>
                                                </div>
                                                <input type="hidden" name="product_videos[][url]" value="{{ $video->url }}">
                                                <input type="hidden" name="product_videos[][title]" value="{{ $video->title }}">
                                                <input type="hidden" name="product_videos[][description]" value="{{ $video->description }}">
                                                <input type="hidden" name="product_videos[][position]" value="{{ $video->position }}">
                                            </div>
                                        @endforeach
                                    @endif
                                </div>
                                <div id="product-videos-empty" class="text-center text-muted py-4 small {{ (isset($product) && $product && $product->videos->isNotEmpty()) ? 'd-none' : '' }}">
                                    {{ __('catalog::catalog.no_videos_yet', [], 'No videos added yet.') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@include('catalog::products.partials.add-video-modal')
