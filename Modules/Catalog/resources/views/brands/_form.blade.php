@php
    $brandName = $brand->name ?? '';
    $brandSlug = $brand->slug ?? '';
    $brandDesc = $brand->description ?? '';
    $metaTitle = $brand->meta_title ?? '';
    $metaDesc = $brand->meta_description ?? '';
@endphp
<input type="hidden" name="create_redirect" id="brand-create-redirect" value="1">

<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.general') }}</h3>
    </div>
    <div class="card-body pt-0">
        <div class="mb-5">
            <label class="form-label required">{{ __('catalog::catalog.brand_name') }}</label>
            <input type="text" class="form-control" name="name" id="brand-name-input" value="{{ old('name', $brandName) }}" required maxlength="255">
            @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-5" id="brand-slug-wrap">
            <label class="form-label">{{ __('catalog::catalog.slug') }}</label>
            <input type="text" class="form-control" name="slug" id="brand-slug" value="{{ old('slug', $brandSlug) }}" placeholder="{{ __('catalog::catalog.slug') }}">
            <div id="brand-slug-feedback" class="feedback d-none"></div>
            @error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-5">
            <div class="form-check form-switch">
                <input type="hidden" name="status" value="inactive">
                <input class="form-check-input" type="checkbox" name="status" value="active" id="brand-status"
                    {{ old('status', $brand->status ?? 'active') === 'active' ? 'checked' : '' }}>
                <label class="form-check-label" for="brand-status">{{ __('catalog::catalog.enabled') }}</label>
            </div>
        </div>
        <div class="mb-5">
            <label class="form-label">{{ __('catalog::catalog.brand_website') }}</label>
            <input type="url" class="form-control" name="website_url" value="{{ old('website_url', $brand->website_url ?? '') }}" placeholder="https://">
            <div class="form-text">{{ __('catalog::catalog.brand_website_hint') }}</div>
            @error('website_url')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-5">
            <label class="form-label">{{ __('catalog::catalog.supplier') }}</label>
            <select class="form-select" name="supplier_id" id="brand-supplier-id">
                <option value="">{{ __('catalog::catalog.select_supplier') }}</option>
                @foreach($suppliers ?? [] as $s)
                    <option value="{{ $s->id }}" {{ (string)old('supplier_id', $brand->supplier_id ?? '') === (string)$s->id ? 'selected' : '' }}>{{ $s->name }}{{ $s->code ? ' (' . $s->code . ')' : '' }}</option>
                @endforeach
            </select>
            @error('supplier_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="mb-0">
            <label class="form-label">{{ __('catalog::catalog.description') }}</label>
            <textarea class="form-control" name="description" id="brand-description" rows="6">{{ old('description', $brandDesc) }}</textarea>
        </div>
    </div>
</div>

<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.image') }}</h3>
    </div>
    <div class="card-body pt-0">
        <p class="text-muted small mb-3">{{ __('catalog::catalog.image_upload_help') }}</p>
        <input type="hidden" name="remove_image" id="brand-remove-image" value="0">
        <div class="d-flex gap-3 align-items-start flex-wrap">
            <div id="brand-logo-zone" class="position-relative brand-logo-upload-zone" style="width: 125px; height: 125px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer; transition: border-color 0.2s;">
                <div id="brand-logo-preview" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center" style="background-size: cover; background-position: center; background-repeat: no-repeat; @if($brand->getFirstMediaUrl('logo')) background-image: url('{{ $brand->getFirstMediaUrl('logo') }}'); @endif"></div>
                <div id="brand-logo-placeholder" class="position-absolute inset-0 d-flex flex-column align-items-center justify-content-center text-gray-500 p-1 text-center {{ $brand->getFirstMediaUrl('logo') ? 'd-none' : '' }}">
                    <i class="ki-duotone ki-picture fs-2x mb-1"><span class="path1"></span><span class="path2"></span></i>
                    <small>{{ __('catalog::catalog.image_upload_click') }}</small>
                </div>
                <input type="file" name="logo" id="brand-logo-input" accept=".png,.jpg,.jpeg,.webp" class="d-none">
            </div>
            <div class="d-flex flex-column gap-1">
                <button type="button" class="btn btn-sm btn-light-danger {{ $brand->getFirstMediaUrl('logo') ? '' : 'd-none' }}" id="btn-remove-brand-logo" data-confirm="{{ __('catalog::catalog.confirm_remove_logo', [], 'Remove this image?') }}">
                    <i class="ki-duotone ki-trash fs-5 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                    {{ __('media::media.delete') }}
                </button>
            </div>
        </div>
    </div>
</div>

<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.seo') }}</h3>
    </div>
    <div class="card-body pt-0">
        <div class="mb-5">
            <label class="form-label" for="brand-meta-title">{{ __('catalog::catalog.meta_title') }}</label>
            <input type="text" class="form-control" name="meta_title" id="brand-meta-title" value="{{ old('meta_title', $metaTitle) }}" maxlength="70">
            <div id="brand_meta_title_seo_bar" class="seo-progress-wrap mt-1"><div class="seo-progress-bar"><div class="seo-progress-fill"></div></div><span class="seo-progress-label">0 / 70</span></div>
        </div>
        <div class="mb-5">
            <label class="form-label" for="brand-meta-description">{{ __('catalog::catalog.meta_description') }}</label>
            <textarea class="form-control" name="meta_description" id="brand-meta-description" rows="3" maxlength="320">{{ old('meta_description', $metaDesc) }}</textarea>
            <div id="brand_meta_description_seo_bar" class="seo-progress-wrap mt-1"><div class="seo-progress-bar"><div class="seo-progress-fill"></div></div><span class="seo-progress-label">0 / 320</span></div>
        </div>
        <div class="mt-4">
            <small class="text-muted d-block mb-2">{{ __('catalog::catalog.seo_preview_title') }}</small>
            <div class="btn-group btn-group-sm mb-2" role="group">
                <input type="radio" class="btn-check" name="brand-seo-preview-device" id="brand-seo-preview-desktop" value="desktop" checked>
                <label class="btn btn-outline-secondary" for="brand-seo-preview-desktop">{{ __('catalog::catalog.seo_preview_desktop') }}</label>
                <input type="radio" class="btn-check" name="brand-seo-preview-device" id="brand-seo-preview-mobile" value="mobile">
                <label class="btn btn-outline-secondary" for="brand-seo-preview-mobile">{{ __('catalog::catalog.seo_preview_mobile') }}</label>
            </div>
            <div id="brand-seo-serp-desktop" class="seo-serp-preview seo-serp-desktop">
                <div class="seo-serp-url" id="brand-seo-preview-url-desktop">—</div>
                <div class="seo-serp-title" id="brand-seo-preview-title-desktop">—</div>
                <div class="seo-serp-desc" id="brand-seo-preview-desc-desktop">—</div>
            </div>
            <div id="brand-seo-serp-mobile" class="seo-serp-preview seo-serp-mobile d-none">
                <div class="seo-serp-url" id="brand-seo-preview-url-mobile">—</div>
                <div class="seo-serp-title" id="brand-seo-preview-title-mobile">—</div>
                <div class="seo-serp-desc" id="brand-seo-preview-desc-mobile">—</div>
            </div>
        </div>
    </div>
</div>

@if(isset($brand) && $brand->exists)
<div class="card card-flush mb-5">
    <div class="card-header">
        <button class="btn btn-link text-start w-100 d-flex align-items-center justify-content-between p-0 text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#brandHistorySection" aria-expanded="false" aria-controls="brandHistorySection">
            <h3 class="card-title mb-0">{{ __('catalog::catalog.history') }}</h3>
            <i class="ki-duotone ki-down fs-3"><span class="path1"></span><span class="path2"></span></i>
        </button>
    </div>
    <div id="brandHistorySection" class="collapse">
        <div class="card-body pt-0">
            <div id="brand-revisions-list" class="list-group list-group-flush">
                <p class="text-muted small mb-0">{{ __('catalog::catalog.no_revisions_yet') }}</p>
            </div>
        </div>
    </div>
</div>
@endif
