@use('Modules\UserManager\App\Enums\UserStatus')
@php
    $currentUser = auth()->user();
    $hasHierarchy = isset($roleHierarchy) && $currentUser instanceof \Modules\UserManager\App\Models\User;
@endphp
@forelse ($users as $user)
@php
    $canViewUser = !$hasHierarchy || $roleHierarchy->canViewUser($currentUser, $user);
    $canActOnUser = !$hasHierarchy || $roleHierarchy->canActOn($currentUser, $user);
    $canDeleteUser = !$hasHierarchy || $roleHierarchy->canDeleteUser($currentUser, $user);
    $isDeleted = $user->trashed();
@endphp
<tr class="@if($isDeleted) table-secondary opacity-75 @endif">
    <td>
        <div class="symbol symbol-circle symbol-50px overflow-hidden">
            @if($canViewUser)
            <a href="{{ route('admin.users.show', $user) }}">
                @if($user->avatar)
                <div class="symbol-label">
                    <img src="{{ asset($user->avatar) }}" alt="{{ $user->full_name }}" class="w-100" />
                </div>
                @else
                <div class="symbol-label fs-3 bg-light-primary text-primary">{{ $user->initials }}</div>
                @endif
            </a>
            @else
            <div>
                @if($user->avatar)
                <div class="symbol-label">
                    <img src="{{ asset($user->avatar) }}" alt="{{ $user->full_name }}" class="w-100" />
                </div>
                @else
                <div class="symbol-label fs-3 bg-light-primary text-primary">{{ $user->initials }}</div>
                @endif
            </div>
            @endif
        </div>
    </td>
    <td>
        @if($canViewUser)
        <a href="{{ route('admin.users.show', $user) }}" class="text-gray-800 text-hover-primary fw-semibold">{{ $user->full_name }}</a>
        @else
        <span class="text-gray-800 fw-semibold">{{ $user->full_name }}</span>
        @endif
    </td>
    <td>{{ $user->email }}</td>
    <td>
        @foreach ($user->roles as $role)
            <span class="badge badge-light-primary">{{ $role->name }}</span>
        @endforeach
        @if ($user->roles->isEmpty())
            <span class="text-muted">-</span>
        @endif
    </td>
    <td>
        @if($user->trashed())
            <span class="badge badge-light-danger fw-bold">{{ __('usermanager::usermanager.status_deleted') }}</span>
        @else
            @php
                $status = $user->status ?? UserStatus::Active;
            @endphp
            <span class="badge {{ $status->badgeClass() }} fw-bold">{{ $status->label() }}</span>
        @endif
    </td>
    <td class="text-center">
        @if($user->hasVerifiedEmail())
        <span class="badge badge-light-success fw-bold" title="{{ __('usermanager::usermanager.email_verified') }}">✔</span>
        @else
        <span class="badge badge-light-warning fw-bold" title="{{ __('usermanager::usermanager.email_not_verified') }}">✖</span>
        @endif
    </td>
    <td>
        @php
            $lastLogin = $user->latestSession?->last_activity;
        @endphp
        @if($lastLogin)
        <span class="text-gray-800">{{ $lastLogin->format('d.m.Y H:i') }}</span>
        <span class="text-muted fs-7 d-block">({{ $lastLogin->diffForHumans() }})</span>
        @else
        <span class="text-muted">-</span>
        @endif
    </td>
    <td>{{ $user->created_at?->format('d.m.Y H:i') }}</td>
    <td class="admin__data-grid-actions-cell">
        <div>
            @if($canViewUser && !$isDeleted)
            <a href="{{ route('admin.user-profile.overview.user', $user) }}" class="admin__action-icon-only" title="{{ __('usermanager::usermanager.user_panel') }}">
                <i class="ki-duotone ki-eye fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
            </a>
            @endif
            <div class="action-select-wrap" style="display: inline-block;">
                <button type="button" class="action-select" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end" style="min-width: 8rem;">
                    <span>{{ __('usermanager::usermanager.actions') }}</span>
                </button>
        <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-200px py-4" data-kt-menu="true">
            @if($canActOnUser && !$user->trashed() && auth()->user()?->can('users.update'))
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ ($user->status ?? UserStatus::Active) === UserStatus::Active ? __('usermanager::usermanager.disable') : __('usermanager::usermanager.enable') }}" data-confirm-text="{{ ($user->status ?? UserStatus::Active) === UserStatus::Active ? __('usermanager::usermanager.confirm_disable') : __('usermanager::usermanager.confirm_enable') }}" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                    @csrf
                    <button type="button" class="menu-link px-3 w-100 text-start border-0 bg-transparent js-confirm-submit">{{ ($user->status ?? UserStatus::Active) === UserStatus::Active ? __('usermanager::usermanager.disable') : __('usermanager::usermanager.enable') }}</button>
                </form>
            </div>
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.reset-password', $user) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="menu-link px-3 w-100 text-start border-0 bg-transparent">{{ __('usermanager::usermanager.reset_password') }}</button>
                </form>
            </div>
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.impersonate', $user) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="menu-link px-3 w-100 text-start border-0 bg-transparent">{{ __('usermanager::usermanager.impersonate') }}</button>
                </form>
            </div>
            @if($user->hasTwoFactorEnabled())
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.two-factor.disable', $user) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.two_factor_disable_confirm') }}" data-confirm-text="" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                    @csrf
                    <button type="button" class="menu-link px-3 w-100 text-start border-0 bg-transparent js-confirm-submit">{{ __('usermanager::usermanager.two_factor_disable') }}</button>
                </form>
            </div>
            @else
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.two-factor.enable', $user) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="menu-link px-3 w-100 text-start border-0 bg-transparent">{{ __('usermanager::usermanager.two_factor_enable') }}</button>
                </form>
            </div>
            @endif
            @if(!$user->hasVerifiedEmail())
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.resend-verification', $user) }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="menu-link px-3 w-100 text-start border-0 bg-transparent">{{ __('usermanager::usermanager.resend_verification_email') }}</button>
                </form>
            </div>
            @endif
            @endif
            @if((($canActOnUser && !$isDeleted) || $canDeleteUser) && (auth()->user()?->can('users.update') || auth()->user()?->can('users.delete')))
            <div class="separator my-2"></div>
            @endif
            @if($canDeleteUser && auth()->user()?->can('users.delete'))
            @if($isDeleted)
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.restore', $user) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.restore') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_restore') }}" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                    @csrf
                    @method('PATCH')
                    <button type="button" class="menu-link px-3 w-100 text-start border-0 bg-transparent js-confirm-submit">{{ __('usermanager::usermanager.restore') }}</button>
                </form>
            </div>
            @else
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.delete') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_delete') }}" data-confirm-icon="warning" data-confirm-danger="true" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_delete_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="menu-link px-3 w-100 text-start border-0 bg-transparent text-danger js-confirm-submit">{{ __('usermanager::usermanager.delete') }}</button>
                </form>
            </div>
            @endif
            @endif
        </div>
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="9" class="text-center py-10 text-muted">{{ __('usermanager::usermanager.no_users') }}</td>
</tr>
@endforelse
