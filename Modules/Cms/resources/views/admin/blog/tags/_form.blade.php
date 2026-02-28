@php
    $tag = $tag ?? null;
@endphp
@if($tag)
<input type="hidden" name="create_redirect" id="blog-tag-create-redirect" value="1">
@endif
<div class="row mt-2">
    <div class="col-12">
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="name">{{ __('cms::cms.name') ?? 'Name' }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="name" id="blog-tag-name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $tag?->name) }}" required>
                @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="slug">{{ __('cms::cms.slug') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="slug" id="blog-tag-slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $tag?->slug) }}" required>
                <div id="blog-tag-slug-feedback" class="feedback d-none"></div>
                @error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::cms.store') }}</label>
            <div class="col-5">
                <select name="store_id" id="blog-tag-store-id" class="form-select">
                    <option value="">{{ __('cms::cms.default') }} ({{ __('cms::cms.all_stores') }})</option>
                    @foreach($stores ?? [] as $s)
                    <option value="{{ $s->id }}" {{ old('store_id', $tag?->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>
</div>
