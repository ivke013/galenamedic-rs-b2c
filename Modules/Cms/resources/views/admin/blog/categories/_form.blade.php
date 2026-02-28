@php
    $category = $category ?? null;
@endphp
@if($category)
<input type="hidden" name="create_redirect" id="blog-category-create-redirect" value="1">
@endif
<div class="row mt-2">
    <div class="col-12">
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="name">{{ __('cms::cms.name') ?? 'Name' }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="name" id="blog-category-name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $category?->name) }}" required>
                @error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="slug">{{ __('cms::cms.slug') }} <span class="text-danger">*</span></label>
            <div class="col-9">
                <input type="text" name="slug" id="blog-category-slug" class="form-control @error('slug') is-invalid @enderror" value="{{ old('slug', $category?->slug) }}" required>
                <div id="blog-category-slug-feedback" class="feedback d-none"></div>
                @error('slug')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::cms.store') }}</label>
            <div class="col-5">
                <select name="store_id" id="blog-category-store-id" class="form-select">
                    <option value="">{{ __('cms::cms.default') }} ({{ __('cms::cms.all_stores') }})</option>
                    @foreach($stores ?? [] as $s)
                    <option value="{{ $s->id }}" {{ old('store_id', $category?->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end">{{ __('cms::blog.parent_category') }}</label>
            <div class="col-5">
                <select name="parent_id" class="form-select">
                    <option value="">{{ __('cms::cms.default') }}</option>
                    @foreach($parentCategories ?? [] as $pc)
                    <option value="{{ $pc->id }}" {{ old('parent_id', $category?->parent_id) == $pc->id ? 'selected' : '' }}>{{ $pc->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="sort_order">{{ __('cms::blog.sort_order') }}</label>
            <div class="col-2">
                <input type="number" name="sort_order" id="sort_order" class="form-control" value="{{ old('sort_order', $category?->sort_order ?? 0) }}" min="0">
            </div>
        </div>
        <div class="form-group row">
            <label class="col-3 col-form-label text-end" for="description">{{ __('cms::blog.description') }}</label>
            <div class="col-9">
                <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" rows="4">{{ old('description', $category?->description) }}</textarea>
                @error('description')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>
</div>
