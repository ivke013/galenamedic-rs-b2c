@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.add_user'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.users_list'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.add_user'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('admin.users.store') }}" method="POST">
            @csrf
            <div class="row mb-5">
                <div class="col-md-6 fv-row">
                    <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.name') }}</label>
                    <input type="text" name="name" class="form-control form-control-solid" value="{{ old('name') }}" required />
                </div>
                <div class="col-md-6 fv-row">
                    <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.email') }}</label>
                    <input type="email" name="email" class="form-control form-control-solid" value="{{ old('email') }}" required />
                </div>
            </div>
            <div class="mb-5 fv-row">
                <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.role') }}</label>
                <select name="role" class="form-select form-select-solid" data-control="select2" required>
                    <option></option>
                    @foreach ($roles as $roleName => $roleValue)
                    <option value="{{ $roleName }}" {{ old('role') == $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="mt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-light">{{ __('usermanager::usermanager.back') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('usermanager::usermanager.submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
