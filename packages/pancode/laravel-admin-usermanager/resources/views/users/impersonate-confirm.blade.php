@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.impersonate'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.impersonate'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="card">
    <div class="card-body text-center py-10">
        <p class="fs-5 text-gray-700 mb-6">{{ __('usermanager::usermanager.impersonate_confirm_text', ['name' => $user->full_name]) }}</p>
        <form action="{{ route('admin.users.impersonate', $user) }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary">{{ __('usermanager::usermanager.impersonate_confirm_button') }}</button>
        </form>
        <a href="{{ route('admin.users.index') }}" class="btn btn-light ms-2">{{ __('usermanager::usermanager.confirm_cancel') }}</a>
    </div>
</div>
@endsection
