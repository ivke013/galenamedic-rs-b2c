{{--
    Reusable slug field with availability check feedback.
    Usage: @include('catalog::partials._slug-field', [
        'name' => 'slug',
        'id' => 'slug',
        'value' => old('slug', $model->slug ?? ''),
        'wrapId' => 'slug-field-wrap',
        'label' => __('catalog::catalog.slug'),
    ])
    Page JS must initialize slug check (checkSlugUrl, suggestSlugUrl, excludeId, storeId from config).
--}}
@php
    $name = $name ?? 'slug';
    $id = $id ?? 'slug';
    $value = $value ?? '';
    $wrapId = $wrapId ?? ($id . '-wrap');
    $feedbackId = $feedbackId ?? ($id . '-feedback');
    $label = $label ?? __('catalog::catalog.slug');
@endphp
<div class="mb-5" id="{{ $wrapId }}">
    <label class="form-label" for="{{ $id }}">{{ $label }}</label>
    <input type="text" class="form-control" name="{{ $name }}" id="{{ $id }}" value="{{ $value }}" placeholder="{{ $placeholder ?? $label }}">
    <div id="{{ $feedbackId }}" class="feedback d-none"></div>
    @error($errorKey ?? $name)
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>
