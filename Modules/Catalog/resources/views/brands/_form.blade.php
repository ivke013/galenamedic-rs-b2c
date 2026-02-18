@php
    $locale = config('app.fallback_locale', 'en');
    $brandName = is_array($brand->name ?? null) ? ($brand->name[$locale] ?? '') : ($brand->name ?? '');
    $brandSlug = is_array($brand->slug ?? null) ? ($brand->slug[$locale] ?? '') : ($brand->slug ?? '');
    $brandDesc = is_array($brand->description ?? null) ? ($brand->description[$locale] ?? '') : '';
    $metaTitle = is_array($brand->meta_title ?? null) ? ($brand->meta_title[$locale] ?? '') : '';
    $metaDesc = is_array($brand->meta_description ?? null) ? ($brand->meta_description[$locale] ?? '') : '';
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
        <div class="mb-0">
            <label class="form-label">{{ __('catalog::catalog.description') }}</label>
            <textarea class="form-control" name="description[{{ $locale }}]" id="brand-description" rows="6">{{ old("description.{$locale}", $brandDesc) }}</textarea>
        </div>
    </div>
</div>

<div class="card card-flush mb-5">
    <div class="card-header">
        <h3 class="card-title">{{ __('catalog::catalog.image') }}</h3>
    </div>
    <div class="card-body pt-0">
        <p class="text-muted small mb-3">{{ __('catalog::catalog.image_upload_help') }}</p>
        <input type="hidden" name="image_media_id" id="brand-image-media-id" value="">
        <input type="hidden" name="remove_image" id="brand-remove-image" value="0">
        <div class="d-flex gap-3 align-items-start flex-wrap">
            <div id="brand-logo-zone" class="position-relative" style="width: 125px; height: 125px; border: 2px dashed var(--bs-gray-400); border-radius: 8px; overflow: hidden; cursor: pointer; transition: border-color 0.2s;">
                <div id="brand-logo-preview" class="w-100 h-100 bg-light d-flex align-items-center justify-content-center" style="background-size: cover; background-position: center; background-repeat: no-repeat; @if($brand->getFirstMediaUrl('logo')) background-image: url('{{ $brand->getFirstMediaUrl('logo') }}'); @endif"></div>
                <div id="brand-logo-placeholder" class="position-absolute inset-0 d-flex flex-column align-items-center justify-content-center text-gray-500 p-1 text-center {{ $brand->getFirstMediaUrl('logo') ? 'd-none' : '' }}">
                    <i class="ki-duotone ki-picture fs-2x mb-1"><span class="path1"></span><span class="path2"></span></i>
                    <small>{{ __('catalog::catalog.image_upload_click') }}</small>
                </div>
                <input type="file" name="logo" id="brand-logo-input" accept=".png,.jpg,.jpeg,.webp" class="d-none">
            </div>
            <div class="d-flex flex-column gap-1">
                <button type="button" class="btn btn-sm btn-light-primary mb-1" id="btn-brand-select-gallery">
                    <i class="ki-duotone ki-picture fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>
                    {{ __('catalog::catalog.select_from_gallery') }}
                </button>
                <button type="button" class="btn btn-sm btn-light-danger {{ $brand->getFirstMediaUrl('logo') ? '' : 'd-none' }}" id="btn-remove-brand-logo">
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
            <label class="form-label">{{ __('catalog::catalog.meta_title') }}</label>
            <input type="text" class="form-control" name="meta_title[{{ $locale }}]" value="{{ old("meta_title.{$locale}", $metaTitle) }}" maxlength="70">
        </div>
        <div class="mb-0">
            <label class="form-label">{{ __('catalog::catalog.meta_description') }}</label>
            <textarea class="form-control" name="meta_description[{{ $locale }}]" rows="3" maxlength="160">{{ old("meta_description.{$locale}", $metaDesc) }}</textarea>
        </div>
    </div>
</div>
