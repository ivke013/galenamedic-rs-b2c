@php
    $block = $block ?? null;
@endphp
@push('styles')
<link href="{{ asset('css/admin-crud.css') }}" rel="stylesheet" type="text/css">
@endpush
<div class="row mt-2">
    <div class="col-12">
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="title">{{ __('cms::cms.title') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $block?->title) }}" required>
                @error('title')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="identifier">{{ __('cms::cms.identifier') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="identifier" id="identifier" class="form-control @error('identifier') is-invalid @enderror" value="{{ old('identifier', $block?->identifier) }}" placeholder="my-block" required>
                <div id="block-identifier-feedback" class="feedback d-none"></div>
                @error('identifier')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="store_id">{{ __('cms::cms.store') }}</label>
            <div class="col-5">
                <select name="store_id" id="store_id" class="form-select">
                    <option value="">{{ __('cms::cms.default') }} ({{ __('cms::cms.all_stores') }})</option>
                    @foreach($stores ?? [] as $s)
                    <option value="{{ $s->id }}" {{ old('store_id', $block?->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="status">{{ __('cms::cms.status') }}</label>
            <div class="col-9 d-flex align-items-center">
                <div class="form-check form-switch">
                    <input type="hidden" name="status" value="disabled">
                    <input class="form-check-input" type="checkbox" name="status" id="status" value="enabled"
                        {{ old('status', $block?->status ?? 'enabled') === 'enabled' ? 'checked' : '' }}>
                    <label class="form-check-label" for="status">{{ __('cms::cms.enabled') }}</label>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="cms-page-accordion mt-4">
    <div class="accordion accordion-icon-collapse" id="cmsBlockAccordion">
        <div class="accordion-item">
            <div class="accordion-header">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#cmsBlockContentSection" aria-expanded="false" aria-controls="cmsBlockContentSection">
                    <span class="accordion-title">{{ __('cms::cms.content_label') }}</span>
                    <span class="accordion-icon"><i class="ki-duotone ki-down fs-3"></i></span>
                </button>
            </div>
            <div id="cmsBlockContentSection" class="accordion-collapse collapse" data-bs-parent="#cmsBlockAccordion">
                <div class="accordion-body">
                    <div class="row">
                        <div class="col-12">
                            <div class="form-group row">
                                <label class="col-3 col-form-label text-end" for="content">{{ __('cms::cms.content_label') }}</label>
                                <div class="col-9">
                                    <textarea name="content" id="content" class="form-control @error('content') is-invalid @enderror" rows="10">{{ old('content', $block?->content) }}</textarea>
                                    @error('content')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
