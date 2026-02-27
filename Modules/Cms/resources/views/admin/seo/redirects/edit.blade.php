@extends('layouts.app')
@section('page-title', __('cms::cms.edit_redirect'))
@section('toolbar')
@include('partials.toolbar', ['title' => __('cms::cms.edit_redirect'), 'breadcrumbs' => [['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')], ['label' => __('cms::cms.redirects'), 'url' => route('cms.admin.redirects.index')], ['label' => __('cms::cms.edit_redirect'), 'url' => null]]])
@endsection
@section('content')
<div class="card"><div class="card-body">
<form action="{{ route('cms.admin.redirects.update', $redirect) }}" method="POST">@csrf @method('PUT')
<div class="mb-3"><label class="form-label">{{ __('cms::cms.store') }} *</label><select name="store_id" class="form-select @error('store_id') is-invalid @enderror" required>@foreach($stores as $s)<option value="{{ $s->id }}" {{ old('store_id', $redirect->store_id) == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select>@error('store_id')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label">{{ __('cms::cms.source_path') }} *</label><input type="text" name="source_path" class="form-control @error('source_path') is-invalid @enderror" value="{{ old('source_path', $redirect->source_path) }}" required>@error('source_path')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label">{{ __('cms::cms.target_url') }} *</label><input type="text" name="target_url" class="form-control @error('target_url') is-invalid @enderror" value="{{ old('target_url', $redirect->target_url) }}" required>@error('target_url')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label">{{ __('cms::cms.redirect_type') }}</label><select name="redirect_type" class="form-select"><option value="301" {{ old('redirect_type', $redirect->redirect_type) == 301 ? 'selected' : '' }}>301 Permanent</option><option value="302" {{ old('redirect_type', $redirect->redirect_type) == 302 ? 'selected' : '' }}>302 Temporary</option></select></div>
<div class="mb-3"><label class="form-label">{{ __('cms::cms.status') }}</label><select name="status" class="form-select"><option value="active" {{ old('status', $redirect->status) === 'active' ? 'selected' : '' }}>{{ __('cms::cms.active') }}</option><option value="inactive" {{ old('status', $redirect->status) === 'inactive' ? 'selected' : '' }}>{{ __('cms::cms.inactive') }}</option></select></div>
<button type="submit" class="btn btn-primary">{{ __('cms::cms.save') }}</button><a href="{{ route('cms.admin.redirects.index') }}" class="btn btn-secondary">{{ __('cms::cms.cancel') }}</a>
</form></div></div>
@endsection
