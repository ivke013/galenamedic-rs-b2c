@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.add_role'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.roles_list'), 'url' => route('admin.roles.index')],
        ['label' => __('usermanager::usermanager.add_role'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('admin.roles.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="role-create-form" class="action-default primary">
                <span>{{ __('usermanager::usermanager.submit') }}</span>
            </button>
        </div>
    </div>
</div>
<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
        <form id="role-create-form" action="{{ route('admin.roles.store') }}" method="POST">
            @csrf
            <div class="mb-10">
                <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.role_name') }}</label>
                <input type="text" name="name" class="form-control form-control-solid @error('name') is-invalid @enderror" value="{{ old('name') }}" placeholder="{{ __('usermanager::usermanager.role_name_placeholder') }}" required />
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <div class="separator my-10"></div>
            <h5 class="mb-5">{{ __('usermanager::usermanager.permissions') }}</h5>
            <p class="text-muted fs-7 mb-5">{{ __('usermanager::usermanager.permissions_hint') }}</p>

            @foreach ($permissionsGrouped as $group => $permissions)
            <div class="mb-8">
                <div class="fw-bold fs-6 text-gray-700 text-uppercase mb-3">{{ __('usermanager::usermanager.permission_groups.' . $group) }}</div>
                <div class="d-flex flex-wrap gap-4">
                    @foreach ($permissions as $permission)
                    <label class="form-check form-check-custom form-check-solid">
                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $permission->name }}" {{ in_array($permission->name, old('permissions', [])) ? 'checked' : '' }} />
                        <span class="form-check-label fw-semibold text-gray-700">{{ \Illuminate\Support\Arr::get(trans('usermanager::usermanager.permission_labels'), $permission->name) ?? $permission->name }}</span>
                    </label>
                    @endforeach
                </div>
            </div>
            @endforeach

        </form>
</div>
@endsection
