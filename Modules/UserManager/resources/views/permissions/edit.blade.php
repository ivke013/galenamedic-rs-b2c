@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.edit_permission'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.permissions_list'), 'url' => route('admin.permissions.index')],
        ['label' => $permission->name, 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.permissions.update', $permission) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="mb-10">
                <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.permission_name') }}</label>
                <input type="text" name="name" class="form-control form-control-solid @error('name') is-invalid @enderror" value="{{ old('name', $permission->name) }}" placeholder="{{ __('usermanager::usermanager.permission_name_placeholder') }}" required />
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="form-text">{{ __('usermanager::usermanager.permission_name_hint') }}</div>
            </div>
            <div class="mb-10">
                <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.guard_name') }}</label>
                <select name="guard_name" class="form-select form-select-solid @error('guard_name') is-invalid @enderror">
                    <option value="web" {{ old('guard_name', $permission->guard_name) === 'web' ? 'selected' : '' }}>web</option>
                </select>
                @error('guard_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="separator my-10"></div>
            <div>
                <a href="{{ route('admin.permissions.index') }}" class="btn btn-light">{{ __('usermanager::usermanager.discard') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('usermanager::usermanager.submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
