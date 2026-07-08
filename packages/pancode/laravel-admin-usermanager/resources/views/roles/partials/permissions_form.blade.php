{{-- Form fields: role name (optional, for add modal), then permissions table. Admin ne vidi admin_management grupu – samo Super Admin sme da je menja. --}}
@php
    $selectedPermissions = $selectedPermissions ?? [];
    $nameValue = $nameValue ?? '';
    $nameFieldName = $nameFieldName ?? 'name';
    $roleHierarchy = app(\Modules\UserManager\App\Services\RoleHierarchyService::class);
    $isSuperAdmin = auth()->user() instanceof \Modules\UserManager\App\Models\User && $roleHierarchy->isSuperAdmin(auth()->user());
@endphp
<div class="fv-row mb-10">
    <label class="fs-5 fw-bold form-label mb-2"><span class="required">{{ __('usermanager::usermanager.role_name') }}</span></label>
    <input class="form-control form-control-solid @error($nameFieldName) is-invalid @enderror" placeholder="{{ __('usermanager::usermanager.role_name_placeholder') }}" name="{{ $nameFieldName }}" value="{{ old($nameFieldName, $nameValue) }}" required />
    @error($nameFieldName)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
</div>
<div class="fv-row">
    <label class="fs-5 fw-bold form-label mb-2">{{ __('usermanager::usermanager.permissions') }}</label>
    <div class="table-responsive">
        <table class="table align-middle table-row-dashed fs-6 gy-5">
            <tbody class="text-gray-600 fw-semibold">
                @foreach ($permissionsGrouped as $group => $permissions)
                @if($group === 'admin_management' && !$isSuperAdmin)
                @continue
                @endif
                <tr>
                    <td class="text-gray-800 fw-bold">{{ __('usermanager::usermanager.permission_groups.' . $group) }}</td>
                    <td>
                        <div class="d-flex flex-wrap gap-3 gap-lg-5">
                            @foreach ($permissions as $permission)
                            <label class="form-check form-check-sm form-check-custom form-check-solid">
                                <input class="form-check-input js-permission-checkbox" type="checkbox" name="permissions[]" value="{{ $permission->name }}" {{ in_array($permission->name, old('permissions', $selectedPermissions)) ? 'checked' : '' }} />
                                <span class="form-check-label">{{ \Illuminate\Support\Arr::get(trans('usermanager::usermanager.permission_labels'), $permission->name) ?? $permission->name }}</span>
                            </label>
                            @endforeach
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
