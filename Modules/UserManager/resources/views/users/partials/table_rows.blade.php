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
    $canBulkSelect = $canActOnUser || $canDeleteUser;
@endphp
<tr>
    @if($currentUser?->can('users.update') || $currentUser?->can('users.delete'))
    <td>
        @if($canBulkSelect)
        <div class="form-check form-check-sm form-check-custom form-check-solid">
            <input class="form-check-input js-user-checkbox" type="checkbox" value="{{ $user->id }}" data-user-id="{{ $user->id }}" />
        </div>
        @endif
    </td>
    @endif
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
        @php
            $status = $user->status ?? UserStatus::Active;
        @endphp
        <span class="badge {{ $status->badgeClass() }} fw-bold">{{ $status->label() }}</span>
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
    <td class="text-end">
        <a href="#" class="btn btn-light btn-active-light-primary btn-flex btn-center btn-sm" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
            {{ __('usermanager::usermanager.actions') }}
            <i class="ki-duotone ki-down fs-5 ms-1">
                <span class="path1"></span>
                <span class="path2"></span>
            </i>
        </a>
        <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-200px py-4" data-kt-menu="true">
            @if($canViewUser)
            <div class="menu-item px-3">
                <a href="{{ route('admin.users.show', $user) }}" class="menu-link px-3">{{ __('usermanager::usermanager.view_user') }}</a>
            </div>
            <div class="menu-item px-3">
                <a href="{{ route('admin.users.activity', $user) }}" class="menu-link px-3">{{ __('usermanager::usermanager.view_activity') }}</a>
            </div>
            @endif
            @if($canActOnUser && auth()->user()?->can('users.update'))
            <div class="menu-item px-3">
                <a href="{{ route('admin.users.edit', $user) }}" class="menu-link px-3">{{ __('usermanager::usermanager.edit_user') }}</a>
            </div>
            <div class="menu-item px-3">
                <a href="{{ route('admin.user-profile.overview.user', $user) }}" class="menu-link px-3">{{ __('usermanager::usermanager.user_panel') }}</a>
            </div>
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
            @if(($canActOnUser && auth()->user()?->can('users.update')) || ($canDeleteUser && auth()->user()?->can('users.delete')))
            <div class="separator my-2"></div>
            @endif
            @if($canDeleteUser && auth()->user()?->can('users.delete'))
            <div class="menu-item px-3">
                <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.delete') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_delete') }}" data-confirm-icon="warning" data-confirm-danger="true" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_delete_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="button" class="menu-link px-3 w-100 text-start border-0 bg-transparent text-danger js-confirm-submit">{{ __('usermanager::usermanager.delete') }}</button>
                </form>
            </div>
            @endif
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="{{ (auth()->user()?->can('users.update') || auth()->user()?->can('users.delete')) ? 10 : 9 }}" class="text-center py-10 text-muted">{{ __('usermanager::usermanager.no_users') }}</td>
</tr>
@endforelse
