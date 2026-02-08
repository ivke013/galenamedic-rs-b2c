@php
    $assignableRoles = $assignableRoles ?? [];
    $selectedValue = $selectedValue ?? (isset($user) ? $user->roles->first()?->name : null);
    $name = $name ?? 'role';
    $required = $required ?? true;
    $select2 = $select2 ?? true;
@endphp
<div class="fv-row mb-7">
    <label class="{{ $required ? 'required' : '' }} fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.role') }}</label>
    <select name="{{ $name }}" class="form-select form-select-solid fw-bold" @if($select2) data-control="select2" data-placeholder="{{ __('usermanager::usermanager.select_role') }}" data-hide-search="true" @endif {{ $required ? 'required' : '' }}>
        <option value="">{{ __('usermanager::usermanager.select_role') }}</option>
        @foreach ($assignableRoles as $roleName => $roleValue)
        <option value="{{ $roleName }}" {{ $selectedValue == $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
        @endforeach
    </select>
</div>
