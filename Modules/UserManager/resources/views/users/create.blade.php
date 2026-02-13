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
            @include('usermanager::users.partials.add_user_form', ['assignableRoles' => $roles ?? [], 'countries' => $countries ?? []])
            <div class="d-flex justify-content-end gap-2 pt-5 border-top mt-5">
                <a href="{{ route('admin.users.index') }}" class="btn btn-light">{{ __('usermanager::usermanager.back') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('usermanager::usermanager.submit') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection
