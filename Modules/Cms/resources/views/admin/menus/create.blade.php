@extends('layouts.app')
@section('page-title', __('cms::cms.create_menu'))
@section('toolbar')
@include('partials.toolbar', ['title' => __('cms::cms.create_menu'), 'breadcrumbs' => [['label' => __('cms::cms.content'), 'url' => route('cms.admin.pages.index')], ['label' => __('cms::cms.menus'), 'url' => route('cms.admin.menus.index')], ['label' => __('cms::cms.create_menu'), 'url' => null]]])
@endsection
@section('content')
<div class="card"><div class="card-body">
<form action="{{ route('cms.admin.menus.store') }}" method="POST">@csrf
<div class="mb-3"><label class="form-label">{{ __('cms::cms.store') }}</label><select name="store_id" class="form-select"><option value="">{{ __('cms::cms.default') }}</option>@foreach($stores as $s)<option value="{{ $s->id }}" {{ old('store_id') == $s->id ? 'selected' : '' }}>{{ $s->name }}</option>@endforeach</select></div>
<div class="mb-3"><label class="form-label">{{ __('cms::cms.location') }} *</label><input type="text" name="location" class="form-control @error('location') is-invalid @enderror" value="{{ old('location') }}" placeholder="header" required>@error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-label">{{ __('cms::cms.name') }} *</label><input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="mb-3"><label class="form-check"><input type="checkbox" name="is_active" value="1" class="form-check-input" {{ old('is_active', true) ? 'checked' : '' }}> {{ __('cms::cms.is_active') }}</label></div>
<button type="submit" class="btn btn-primary">{{ __('cms::cms.save') }}</button><a href="{{ route('cms.admin.menus.index') }}" class="btn btn-secondary">{{ __('cms::cms.cancel') }}</a>
</form></div></div>
@endsection
