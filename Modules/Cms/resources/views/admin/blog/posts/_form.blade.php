@php
    $post = $post ?? null;
@endphp
@push('styles')
<style>
#blog-seo-serp-desktop,
#blog-seo-serp-mobile {
    font-family: arial, sans-serif;
    padding: 16px 20px;
    background: #fff;
    border: 1px solid #dadce0;
    border-radius: 8px;
    box-shadow: 0 1px 2px rgba(60, 64, 67, 0.1);
}
#blog-seo-serp-desktop { max-width: 600px; }
#blog-seo-serp-mobile { max-width: 360px; font-size: 0.9em; }
#blog-seo-serp-desktop .seo-serp-url,
#blog-seo-serp-mobile .seo-serp-url { font-size: 14px; color: #5f6368; line-height: 1.3; margin-bottom: 2px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
#blog-seo-serp-desktop .seo-serp-title,
#blog-seo-serp-mobile .seo-serp-title { font-size: 20px; color: #1a0dab; line-height: 1.3; margin-bottom: 3px; font-weight: 400; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
#blog-seo-serp-mobile .seo-serp-title { font-size: 18px; }
#blog-seo-serp-desktop .seo-serp-desc,
#blog-seo-serp-mobile .seo-serp-desc { font-size: 14px; color: #4d5156; line-height: 1.58; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
</style>
@endpush
@if($post)
<input type="hidden" name="create_redirect" id="blog-create-redirect" value="1">
@endif
<div class="row mt-2">
    <div class="col-12">
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="title">{{ __('cms::cms.title') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="title" id="blog-title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $post?->title) }}" required>
                @error('title')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="slug">{{ __('cms::cms.slug') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="slug" id="blog-slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $post?->slug) }}" required>
                <div id="blog-slug-feedback" class="feedback d-none"></div>
                @error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::cms.status') }}</label>
            <div class="col-2">
                <select name="status" class="form-select">
                    <option value="draft" {{ old('status', $post?->status ?? 'draft') === 'draft' ? 'selected' : '' }}>{{ __('cms::cms.draft') }}</option>
                    <option value="published" {{ old('status', $post?->status) === 'published' ? 'selected' : '' }}>{{ __('cms::cms.published') }}</option>
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::cms.store') }}</label>
            <div class="col-5">
                <select name="store_id" id="blog-store-id" class="form-select">
                    <option value="">{{ __('cms::cms.default') }} ({{ __('cms::cms.all_stores') }})</option>
                    @foreach($stores ?? [] as $s)
                    <option value="{{ $s->id }}" {{ old('store_id', $post?->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::blog.author') }}</label>
            <div class="col-5">
                <select name="author_id" class="form-select">
                    <option value="">{{ __('cms::cms.default') }}</option>
                    @foreach($users ?? [] as $u)
                    <option value="{{ $u->id }}" {{ old('author_id', $post?->author_id) == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="excerpt">{{ __('cms::blog.excerpt') }}</label>
            <div class="col-9">
                <textarea name="excerpt" id="excerpt" class="form-control @error('excerpt') is-invalid @enderror" rows="3">{{ old('excerpt', $post?->excerpt) }}</textarea>
                @error('excerpt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="content">{{ __('cms::cms.content_label') }}</label>
            <div class="col-9">
                <textarea name="content" id="blog-content" class="form-control @error('content') is-invalid @enderror" rows="12">{{ old('content', $post?->content) }}</textarea>
                @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="featured_image">{{ __('cms::blog.featured_image_url') }}</label>
            <div class="col-9">
                <input type="text" name="featured_image" id="featured_image" class="form-control" value="{{ old('featured_image', $post?->featured_image) }}" placeholder="https://...">
                @error('featured_image')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::blog.categories') }}</label>
            <div class="col-9">
                <select name="categories[]" id="blog-categories" class="form-select" multiple size="6">
                    @foreach($categories ?? [] as $c)
                    <option value="{{ $c->id }}" {{ in_array($c->id, old('categories', $post?->categories->pluck('id')->toArray() ?? [])) ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted">{{ __('catalog::catalog.hold_ctrl_to_select') ?? 'Hold Ctrl/Cmd to select multiple' }}</small>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::blog.tags') }}</label>
            <div class="col-9">
                <select name="tags[]" id="blog-tags" class="form-select" multiple size="6">
                    @foreach($tags ?? [] as $t)
                    <option value="{{ $t->id }}" {{ in_array($t->id, old('tags', $post?->tags->pluck('id')->toArray() ?? [])) ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
                <small class="form-text text-muted">{{ __('catalog::catalog.hold_ctrl_to_select') ?? 'Hold Ctrl/Cmd to select multiple' }}</small>
            </div>
        </div>
    </div>
</div>

<div class="cms-page-accordion mt-4">
    <div class="accordion accordion-icon-collapse" id="blogPostAccordion">
        {{-- Schedule --}}
        <div class="accordion-item">
            <div class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#blogScheduleSection" aria-expanded="false" aria-controls="blogScheduleSection">
                    <span class="accordion-title">{{ __('cms::blog.schedule') }}: {{ __('cms::cms.publish_at') }} / {{ __('cms::cms.unpublish_at') }}</span>
                    <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                </button>
            </div>
            <div id="blogScheduleSection" class="accordion-collapse collapse" data-bs-parent="#blogPostAccordion">
                <div class="accordion-body">
                    <div class="form-group row">
                        <label class="col-3 col-form-label text-end">{{ __('cms::cms.publish_at') }}</label>
                        <div class="col-6">
                            <input type="datetime-local" name="publish_at" class="form-control" value="{{ old('publish_at', $post?->publish_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-3 col-form-label text-end">{{ __('cms::cms.unpublish_at') }}</label>
                        <div class="col-6">
                            <input type="datetime-local" name="unpublish_at" class="form-control" value="{{ old('unpublish_at', $post?->unpublish_at?->format('Y-m-d\TH:i')) }}">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- SEO --}}
        <div class="accordion-item">
            <div class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#blogSeoSection" aria-expanded="false" aria-controls="blogSeoSection">
                    <span class="accordion-title">{{ __('cms::cms.seo') }}</span>
                    <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                </button>
            </div>
            <div id="blogSeoSection" class="accordion-collapse collapse" data-bs-parent="#blogPostAccordion">
                <div class="accordion-body">
                    <div class="row">
                        <div class="col-12 col-lg-6">
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="meta_title">{{ __('cms::cms.meta_title') }}</label>
                                <div class="col-9">
                                    <input type="text" name="meta_title" id="blog-meta-title" class="form-control" value="{{ old('meta_title', $post?->meta_title) }}">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="meta_description">{{ __('cms::cms.meta_description') }}</label>
                                <div class="col-9">
                                    <textarea name="meta_description" id="blog-meta-description" class="form-control" rows="2">{{ old('meta_description', $post?->meta_description) }}</textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="meta_robots">{{ __('cms::cms.meta_robots') }}</label>
                                <div class="col-9">
                                    <select name="meta_robots" id="meta_robots" class="form-select">
                                        <option value="">{{ __('cms::cms.meta_robots_default') }}</option>
                                        <option value="index,follow" {{ old('meta_robots', $post?->meta_robots) === 'index,follow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_index_follow') }}</option>
                                        <option value="index,nofollow" {{ old('meta_robots', $post?->meta_robots) === 'index,nofollow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_index_nofollow') }}</option>
                                        <option value="noindex,follow" {{ old('meta_robots', $post?->meta_robots) === 'noindex,follow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_noindex_follow') }}</option>
                                        <option value="noindex,nofollow" {{ old('meta_robots', $post?->meta_robots) === 'noindex,nofollow' ? 'selected' : '' }}>{{ __('cms::cms.meta_robots_noindex_nofollow') }}</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="canonical_url">{{ __('cms::cms.canonical_url') }}</label>
                                <div class="col-9">
                                    <input type="text" name="canonical_url" id="canonical_url" class="form-control" value="{{ old('canonical_url', $post?->canonical_url) }}">
                                </div>
                            </div>
                            <div class="form-group row mt-4">
                                <div class="col-12">
                                    <small class="text-muted d-block mb-2">{{ __('catalog::catalog.seo_preview_title') ?? 'SERP Preview' }}</small>
                                    <div class="btn-group btn-group-sm mb-2" role="group">
                                        <input type="radio" class="btn-check" name="blog-seo-preview-device" id="blog-seo-preview-desktop" value="desktop" checked>
                                        <label class="btn btn-outline-secondary" for="blog-seo-preview-desktop">{{ __('catalog::catalog.seo_preview_desktop') ?? 'Desktop' }}</label>
                                        <input type="radio" class="btn-check" name="blog-seo-preview-device" id="blog-seo-preview-mobile" value="mobile">
                                        <label class="btn btn-outline-secondary" for="blog-seo-preview-mobile">{{ __('catalog::catalog.seo_preview_mobile') ?? 'Mobile' }}</label>
                                    </div>
                                    <div id="blog-seo-serp-desktop" class="seo-serp-preview seo-serp-desktop">
                                        <div class="seo-serp-url" id="blog-seo-preview-url-desktop">—</div>
                                        <div class="seo-serp-title" id="blog-seo-preview-title-desktop">—</div>
                                        <div class="seo-serp-desc" id="blog-seo-preview-desc-desktop">—</div>
                                    </div>
                                    <div id="blog-seo-serp-mobile" class="seo-serp-preview seo-serp-mobile d-none">
                                        <div class="seo-serp-url" id="blog-seo-preview-url-mobile">—</div>
                                        <div class="seo-serp-title" id="blog-seo-preview-title-mobile">—</div>
                                        <div class="seo-serp-desc" id="blog-seo-preview-desc-mobile">—</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-6">
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="og_title">{{ __('cms::cms.og_title') }}</label>
                                <div class="col-9">
                                    <input type="text" name="og_title" id="blog-og-title" class="form-control" value="{{ old('og_title', $post?->og_title) }}">
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="og_description">{{ __('cms::cms.og_description') }}</label>
                                <div class="col-9">
                                    <textarea name="og_description" id="blog-og-description" class="form-control" rows="2">{{ old('og_description', $post?->og_description) }}</textarea>
                                </div>
                            </div>
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="og_image">{{ __('cms::blog.og_image') }}</label>
                                <div class="col-9">
                                    <input type="text" name="og_image" id="og_image" class="form-control" value="{{ old('og_image', $post?->og_image) }}" placeholder="https://...">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
