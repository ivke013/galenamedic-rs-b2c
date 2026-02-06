@use('Modules\UserManager\App\Enums\UserStatus')
@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.edit_user'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.users_list'), 'url' => route('admin.users.index')],
        ['label' => $user->full_name, 'url' => route('admin.users.show', $user)],
        ['label' => __('usermanager::usermanager.edit'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.users.update', $user) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="row mb-5">
                <div class="col-md-6 fv-row">
                    <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.name') }}</label>
                    <input type="text" name="name" class="form-control form-control-solid" value="{{ old('name', $user->name) }}" required />
                </div>
                <div class="col-md-6 fv-row">
                    <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.email') }}</label>
                    <input type="email" name="email" class="form-control form-control-solid" value="{{ old('email', $user->email) }}" required />
                </div>
            </div>
            <div class="row mb-5">
                <div class="col-md-6 fv-row">
                    <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.status') }}</label>
                    <select name="status" class="form-select form-select-solid">
                        @foreach([UserStatus::Active, UserStatus::Disabled, UserStatus::Banned] as $s)
                        <option value="{{ $s->value }}" {{ old('status', $user->status?->value) == $s->value ? 'selected' : '' }}>{{ $s->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6 fv-row">
                    <label class="fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.role') }}</label>
                    <select name="role" class="form-select form-select-solid" data-control="select2">
                        @foreach ($roles as $roleName => $roleValue)
                        <option value="{{ $roleName }}" {{ $user->roles->contains('name', $roleName) ? 'selected' : '' }}>{{ $roleName }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-5">
                <a href="{{ route('admin.users.show', $user) }}" class="btn btn-light">{{ __('usermanager::usermanager.back') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('usermanager::usermanager.submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
