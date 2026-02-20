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
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('admin.permissions.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="permission-edit-form" class="action-default primary">
                <span>{{ __('usermanager::usermanager.submit') }}</span>
            </button>
        </div>
    </div>
</div>
<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
        <form id="permission-edit-form" action="{{ route('admin.permissions.update', $permission) }}" method="POST">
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
        </form>
</div>
@endsection
