@php
    $page = $page ?? null;
@endphp
@push('styles')
<style>
/* Google SERP preview style for CMS pages */
#cms-seo-serp-desktop,
#cms-seo-serp-mobile {
    font-family: arial, sans-serif;
    padding: 16px 20px;
    background: #fff;
    border: 1px solid #dadce0;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(60, 64, 67, 0.1);
}
#cms-seo-serp-desktop { max-width: 600px; }
#cms-seo-serp-mobile { max-width: 360px; font-size: 0.9em; }
#cms-seo-serp-desktop .seo-serp-url,
#cms-seo-serp-mobile .seo-serp-url {
    font-size: 14px;
    color: #5f6368;
    line-height: 1.3;
    margin-bottom: 2px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
#cms-seo-serp-desktop .seo-serp-title,
#cms-seo-serp-mobile .seo-serp-title {
    font-size: 20px;
    color: #1a0dab;
    line-height: 1.3;
    margin-bottom: 3px;
    font-weight: 400;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
#cms-seo-serp-mobile .seo-serp-title { font-size: 18px; }
#cms-seo-serp-desktop .seo-serp-desc,
#cms-seo-serp-mobile .seo-serp-desc {
    font-size: 14px;
    color: #4d5156;
    line-height: 1.58;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
@endpush
@if($page)
<input type="hidden" name="create_redirect" id="cms-create-redirect" value="1">
@endif
<div class="row mt-2">
    <div class="col-12">
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="title">{{ __('cms::cms.title') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $page?->title) }}" required>
                @error('title')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="slug">{{ __('cms::cms.slug') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="slug" id="slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $page?->slug) }}" required>
                <div id="page-slug-feedback" class="feedback d-none"></div>
                @error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::cms.status') }}</label>
            <div class="col-2">
                <select name="status" class="form-select">
                    <option value="draft" {{ old('status', $page?->status ?? 'draft') === 'draft' ? 'selected' : '' }}>{{ __('cms::cms.draft') }}</option>
                    <option value="published" {{ old('status', $page?->status) === 'published' ? 'selected' : '' }}>{{ __('cms::cms.published') }}</option>
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::cms.store') }}</label>
            <div class="col-5">
                <select name="store_id" id="store_id" class="form-select">
                    <option value="">{{ __('cms::cms.default') }} ({{ __('cms::cms.all_stores') }})</option>
                    @foreach($stores ?? [] as $s)
                    <option value="{{ $s->id }}" {{ old('store_id', $page?->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="content">{{ __('cms::cms.content_label') }}</label>
            <div class="col-9">
                <div class="d-flex justify-content-end mb-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" id="cms-add-block-btn" title="{{ __('cms::cms.add_block') ?? 'Add Block' }}">
                        <i class="ki-duotone ki-plus fs-5"></i> {{ __('cms::cms.add_block') ?? 'Add Block' }}
                    </button>
                </div>
                <textarea name="content" id="content" class="form-control @error('content') is-invalid @enderror" rows="12">{{ old('content', $page?->content) }}</textarea>
                <small class="form-text text-muted d-block mt-1">{{ __('cms::cms.block_shortcode_hint') }}</small>
                @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>

<div class="cms-page-accordion mt-4">
    <div class="accordion accordion-icon-collapse" id="cmsPageAccordion">

        {{-- Schedule --}}
        <div class="accordion-item">
            <div class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cmsPageScheduleSection" aria-expanded="false" aria-controls="cmsPageScheduleSection">
                    <span class="accordion-title">{{ __('cms::cms.publish_at') }} / {{ __('cms::cms.unpublish_at') }}</span>
                    <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                </button>
            </div>
            <div id="cmsPageScheduleSection" class="accordion-collapse collapse" data-bs-parent="#cmsPageAccordion">
                <div class="accordion-body">
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end">{{ __('cms::cms.publish_at') }}</label>
                                <div class="col-6">
                                    <input type="datetime-local" name="publish_at" id="publish_at" class="form-control" value="{{ old('publish_at', $page?->publish_at?->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i')) }}">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end">{{ __('cms::cms.unpublish_at') }}</label>
                                <div class="col-6">
                                    <input type="datetime-local" name="unpublish_at" class="form-control" value="{{ old('unpublish_at', $page?->unpublish_at?->format('Y-m-d\TH:i')) }}">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end">{{ __('cms::cms.template_key') }}</label>
                                <div class="col-6">
                                    <input type="text" name="template_key" class="form-control" value="{{ old('template_key', $page?->template_key) }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SEO --}}
        <div class="accordion-item">
            <div class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cmsPageSeoSection" aria-expanded="false" aria-controls="cmsPageSeoSection">
                    <span class="accordion-title">{{ __('cms::cms.seo') }}</span>
                    <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                </button>
            </div>
            <div id="cmsPageSeoSection" class="accordion-collapse collapse" data-bs-parent="#cmsPageAccordion">
                <div class="accordion-body">
                    <div class="row">
                        <div class="col-12 col-lg-6">
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="meta_title">{{ __('cms::cms.meta_title') }}</label>
                                <div class="col-9">
                                    <input type="text" name="meta_title" id="meta_title" class="form-control" value="{{ old('meta_title', $page?->meta_title) }}">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="meta_description">{{ __('cms::cms.meta_description') }}</label>
                                <div class="col-9">
                                    <textarea name="meta_description" id="meta_description" class="form-control" rows="2">{{ old('meta_description', $page?->meta_description) }}</textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="meta_robots">{{ __('cms::cms.meta_robots') }}</label>
                                <div class="col-9">
                                    <select name="meta_robots" id="meta_robots" class="form-select">
                                        <option value="">{{ __('cms::cms.meta_robots_default') }}</option>
                                        <option value="index,follow" {{ old('meta_robots', $page?->meta_robots) === 'index,follow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_index_follow') }}</option>
                                        <option value="index,nofollow" {{ old('meta_robots', $page?->meta_robots) === 'index,nofollow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_index_nofollow') }}</option>
                                        <option value="noindex,follow" {{ old('meta_robots', $page?->meta_robots) === 'noindex,follow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_noindex_follow') }}</option>
                                        <option value="noindex,nofollow" {{ old('meta_robots', $page?->meta_robots) === 'noindex,nofollow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_noindex_nofollow') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="canonical_url">{{ __('cms::cms.canonical_url') }}</label>
                                <div class="col-9">
                                    <input type="text" name="canonical_url" id="canonical_url" class="form-control" value="{{ old('canonical_url', $page?->canonical_url) }}" placeholder="o-nama">
                                </div>
                            </div>
                            <div class="form-group row mt-4">
                                <div class="col-12">
                                    <small class="text-muted d-block mb-2">{{ __('catalog::catalog.seo_preview_title') }}</small>
                                    <div class="btn-group btn-group-sm mb-2" role="group">
                                        <input type="radio" class="btn-check" name="cms-seo-preview-device" id="cms-seo-preview-desktop" value="desktop" checked>
                                        <label class="btn btn-outline-secondary" for="cms-seo-preview-desktop">{{ __('catalog::catalog.seo_preview_desktop') }}</label>
                                        <input type="radio" class="btn-check" name="cms-seo-preview-device" id="cms-seo-preview-mobile" value="mobile">
                                        <label class="btn btn-outline-secondary" for="cms-seo-preview-mobile">{{ __('catalog::catalog.seo_preview_mobile') }}</label>
                                    </div>
                                    <div id="cms-seo-serp-desktop" class="seo-serp-preview seo-serp-desktop">
                                        <div class="seo-serp-url" id="cms-seo-preview-url-desktop">—</div>
                                        <div class="seo-serp-title" id="cms-seo-preview-title-desktop">—</div>
                                        <div class="seo-serp-desc" id="cms-seo-preview-desc-desktop">—</div>
                                    </div>
                                    <div id="cms-seo-serp-mobile" class="seo-serp-preview seo-serp-mobile d-none">
                                        <div class="seo-serp-url" id="cms-seo-preview-url-mobile">—</div>
                                        <div class="seo-serp-title" id="cms-seo-preview-title-mobile">—</div>
                                        <div class="seo-serp-desc" id="cms-seo-preview-desc-mobile">—</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="og_title">{{ __('cms::cms.og_title') }}</label>
                                <div class="col-9">
                                    <input type="text" name="og_title" id="og_title" class="form-control" value="{{ old('og_title', $page?->og_title) }}">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="og_description">{{ __('cms::cms.og_description') }}</label>
                                <div class="col-9">
                                    <textarea name="og_description" id="og_description" class="form-control" rows="2">{{ old('og_description', $page?->og_description) }}</textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end">{{ __('cms::cms.og_image_id') }}</label>
                                <div class="col-9">
                                    <input type="hidden" name="og_image_id" id="og-image-id" value="{{ old('og_image_id', $page?->og_image_id) }}">
                                    <div id="og-image-preview-wrap" class="mb-2">
                                        @if($page?->ogImage)
                                        <img id="og-image-preview" src="{{ $page->ogImage->url }}" alt="OG" class="img-thumbnail" style="max-width: 200px; max-height: 150px;">
                                        @else
                                        <img id="og-image-preview" src="" alt="" class="img-thumbnail d-none" style="max-width: 200px; max-height: 150px;">
                                        @endif
                                    </div>
                                    <div class="d-flex gap-2">
                                        <input type="file" id="og-image-upload" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" class="d-none">
                                        <button type="button" class="btn btn-sm btn-outline-primary" id="og-image-upload-btn">{{ __('cms::cms.upload') ?? 'Upload' }}</button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary d-none" id="og-image-replace-btn">{{ __('cms::cms.replace') ?? 'Replace' }}</button>
                                        <button type="button" class="btn btn-sm btn-outline-danger d-none" id="og-image-delete-btn">{{ __('cms::cms.delete') ?? 'Delete' }}</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
