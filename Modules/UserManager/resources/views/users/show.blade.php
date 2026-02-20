@use('Modules\UserManager\App\Enums\UserStatus')
@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => $user->full_name,
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.users_list'), 'url' => route('admin.users.index')],
        ['label' => $user->full_name, 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-buttons">
            <a href="{{ route('admin.users.index') }}" class="action-back">{{ __('admin.back') ?? __('usermanager::usermanager.back') }}</a>
            <a href="{{ route('admin.user-profile.overview.user', $user) }}" class="action-default primary">{{ __('usermanager::usermanager.edit') }}</a>
        </div>
    </div>
</div>
<div class="admin__data-grid-header" style="margin-top: 0; padding: 1.5rem; background: #fff; border: 1px solid #e3e3e3; border-radius: 0.3rem;">
        <div class="d-flex align-items-center mb-5">
            <div class="symbol symbol-circle symbol-100px overflow-hidden me-5">
                @if($user->avatar)
                <img src="{{ asset($user->avatar) }}" alt="{{ $user->full_name }}" class="w-100" />
                @else
                <div class="symbol-label fs-1 bg-light-primary text-primary">{{ $user->initials }}</div>
                @endif
            </div>
            <div>
                <h2 class="fw-bold mb-1">{{ $user->full_name }}</h2>
                <span class="text-muted">{{ $user->email }}</span>
                <div class="mt-2">
                    @foreach ($user->roles as $role)
                        <span class="badge badge-light-primary me-1">{{ $role->name }}</span>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="separator my-5"></div>
        <div class="row">
            <div class="col-md-6 mb-5">
                <span class="text-muted d-block mb-1">{{ __('usermanager::usermanager.status') }}</span>
                @php
                    $status = $user->status ?? UserStatus::Active;
                @endphp
                <span class="badge {{ $status->badgeClass() }} fw-bold">{{ $status->label() }}</span>
            </div>
            <div class="col-md-6 mb-5">
                <span class="text-muted d-block mb-1">{{ __('usermanager::usermanager.email_verified') }}</span>
                <span class="fw-bold">{{ $user->hasVerifiedEmail() ? '✔' : '✖' }}</span>
            </div>
            <div class="col-md-6 mb-5">
                <span class="text-muted d-block mb-1">{{ __('usermanager::usermanager.last_login') }}</span>
                <span class="fw-bold">{{ $user->latestSession?->last_activity?->format('d.m.Y H:i') ?? '-' }}</span>
            </div>
            <div class="col-md-6 mb-5">
                <span class="text-muted d-block mb-1">{{ __('usermanager::usermanager.created_at') }}</span>
                <span class="fw-bold">{{ $user->created_at?->format('d.m.Y H:i') ?? '-' }}</span>
            </div>
        </div>
</div>
@endsection

@push('scripts')
@if (session('success') || session('error'))
<script>
(function() {
    var msg = @json(session('success') ?? session('error'));
    var isError = @json(session()->has('error'));
    if (msg && typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: isError ? 'error' : 'success',
            title: msg,
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }
})();
</script>
@endif
@endpush
