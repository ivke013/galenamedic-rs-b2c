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
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <button type="button" class="action-back" onclick="window.location.href='{{ route('admin.users.index') }}'">
                <span>{{ __('admin.back') ?? 'Back' }}</span>
            </button>
            <button type="submit" form="user-create-form" class="action-default primary">
                <span>{{ __('usermanager::usermanager.submit') }}</span>
            </button>
        </div>
    </div>
</div>
<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
    <form id="user-create-form" action="{{ route('admin.users.store') }}" method="POST">
        @csrf
        @include('usermanager::users.partials.add_user_form', ['assignableRoles' => $roles ?? [], 'countries' => $countries ?? []])
    </form>
</div>
@endsection
