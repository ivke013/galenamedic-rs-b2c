@forelse ($users as $user)
<tr>
    <td>
        <div class="form-check form-check-sm form-check-custom form-check-solid">
            <input class="form-check-input" type="checkbox" value="{{ $user->id }}" />
        </div>
    </td>
    <td>
        <div class="d-flex align-items-center">
            <div class="symbol symbol-circle symbol-50px overflow-hidden me-3">
                <a href="#">
                    @if($user->avatar)
                    <div class="symbol-label">
                        <img src="{{ asset($user->avatar) }}" alt="{{ $user->full_name }}" class="w-100" />
                    </div>
                    @else
                    <div class="symbol-label fs-3 bg-light-primary text-primary">{{ $user->initials }}</div>
                    @endif
                </a>
            </div>
            <div class="d-flex flex-column">
                <a href="#" class="text-gray-800 text-hover-primary mb-1">{{ $user->full_name }}</a>
                <span>{{ $user->email }}</span>
            </div>
        </div>
    </td>
    <td>
        @foreach ($user->roles as $role)
            <span class="badge badge-light-primary">{{ $role->name }}</span>
        @endforeach
        @if ($user->roles->isEmpty())
            <span class="text-muted">-</span>
        @endif
    </td>
    <td>
        <span class="badge badge-light fw-bold">-</span>
    </td>
    <td>
        @if($user->hasTwoFactorEnabled())
        <span class="badge badge-light-success fw-bold">{{ __('usermanager::usermanager.enabled') }}</span>
        @else
        <span class="text-muted">-</span>
        @endif
    </td>
    <td>{{ $user->created_at?->format('d M Y, g:i A') }}</td>
    <td class="text-end">
        <a href="#" class="btn btn-light btn-active-light-primary btn-flex btn-center btn-sm" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
            {{ __('usermanager::usermanager.actions') }}
            <i class="ki-duotone ki-down fs-5 ms-1">
                <span class="path1"></span>
                <span class="path2"></span>
            </i>
        </a>
        <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-125px py-4" data-kt-menu="true">
            <div class="menu-item px-3">
                <a href="#" class="menu-link px-3">{{ __('usermanager::usermanager.edit') }}</a>
            </div>
            <div class="menu-item px-3">
                <a href="#" class="menu-link px-3">{{ __('usermanager::usermanager.delete') }}</a>
            </div>
        </div>
    </td>
</tr>
@empty
<tr>
    <td colspan="7" class="text-center py-10 text-muted">{{ __('usermanager::usermanager.no_users') }}</td>
</tr>
@endforelse
