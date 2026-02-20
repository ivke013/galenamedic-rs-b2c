@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.permissions_list'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.permissions_list'), 'url' => null],
    ],
])
@endsection

@section('content')
<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            <button type="button" class="action-secondary" data-bs-toggle="modal" data-bs-target="#usermanager_help_modal">
                <span>{{ __('usermanager::usermanager.help.button') }}</span>
            </button>
            @can('permissions.create')
            <a href="{{ route('admin.permissions.create') }}" class="action-default primary">
                <span>{{ __('usermanager::usermanager.add_permission') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <form action="{{ route('admin.permissions.index') }}" method="GET" class="d-flex flex-wrap gap-2 align-items-end" style="flex: 1;" id="permissions-filter-form">
            <div class="admin__form-field" style="margin: 0; min-width: 12rem;">
                <label class="admin__form-field-label">{{ __('usermanager::usermanager.search_permissions') }}</label>
                <input type="text" name="q" class="admin__control-text" value="{{ request('q') }}" placeholder="{{ __('admin.search_placeholder') }}" />
            </div>
            @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}" />@endif
            <div class="admin__form-field" style="margin: 0; min-width: 10rem;">
                <label class="admin__form-field-label">{{ __('usermanager::usermanager.role') }}</label>
                <select name="role" class="admin__control-select">
                    <option value="">{{ __('usermanager::usermanager.filter_all_roles') }}</option>
                    @foreach (($roles ?? []) as $roleName => $roleLabel)
                    <option value="{{ $roleName }}" {{ request('role') === $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="submit" class="action-secondary">{{ __('usermanager::usermanager.apply') }}</button>
            </div>
        </form>
        <div class="admin__control-support-text">
            {{ $permissions->total() }} {{ __('usermanager::usermanager.permissions_list') }}
        </div>
    </div>
</div>

@if (session('success') || session('error'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') ?? session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="admin__data-grid-table">
                <thead>
                    <tr>
                        <th>{{ __('usermanager::usermanager.group') }}</th>
                        <th>{{ __('usermanager::usermanager.permission_name') }}</th>
                        <th>{{ __('usermanager::usermanager.guard_name') }}</th>
                        <th class="admin__data-grid-actions-cell">{{ __('usermanager::usermanager.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($permissions as $permission)
                    @php
                        $parts = explode('.', $permission->name);
                        $prefix = $parts[0] ?? 'other';
                        $groupLabel = \Illuminate\Support\Arr::get(trans('usermanager::usermanager.permission_groups'), $prefix) ?? ucfirst(str_replace('_', ' ', $prefix));
                        $label = \Illuminate\Support\Arr::get(trans('usermanager::usermanager.permission_labels'), $permission->name) ?? $permission->name;
                    @endphp
                    <tr>
                        <td>
                            <span class="badge badge-light-primary">{{ $groupLabel }}</span>
                        </td>
                        <td>
                            <span class="text-gray-800 fw-bold">{{ $label }}</span>
                            @if($label !== $permission->name)
                            <span class="text-muted fs-7 d-block">{{ $permission->name }}</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge badge-light-info">{{ $permission->guard_name }}</span>
                        </td>
                        <td class="admin__data-grid-actions-cell">
                            <div>
                            @can('permissions.update')
                            <a href="{{ route('admin.permissions.edit', $permission) }}" class="admin__action-icon-only" title="{{ __('usermanager::usermanager.edit') }}">
                                <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </a>
                            @endcan
                            @can('permissions.delete')
                            <form action="{{ route('admin.permissions.destroy', $permission) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.delete') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_delete_permission') }}" data-confirm-icon="warning" data-confirm-danger="true" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_delete_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="admin__action-icon-only js-confirm-submit" title="{{ __('usermanager::usermanager.delete') }}">
                                    <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                </button>
                            </form>
                            @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center py-10 text-muted">{{ __('usermanager::usermanager.no_permissions_found') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
    </div>
</div>

@if($permissions->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ __('usermanager::usermanager.pagination_showing', ['first' => $permissions->firstItem() ?? 0, 'last' => $permissions->lastItem() ?? 0, 'total' => $permissions->total()]) }}</span>
        <div>{{ $permissions->links('usermanager::pagination.bootstrap-5-links') }}</div>
    </div>
</div>
@endif

@include('usermanager::partials.help-modal', ['section' => 'permissions'])
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.js-confirm-form .js-confirm-submit').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var form = btn.closest('.js-confirm-form');
            var title = form.getAttribute('data-confirm-title') || '{{ __("usermanager::usermanager.delete") }}';
            var text = form.getAttribute('data-confirm-text') || '';
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: title, text: text, icon: 'warning', showCancelButton: true, confirmButtonText: form.getAttribute('data-confirm-confirm') || '{{ __("usermanager::usermanager.confirm_yes") }}', cancelButtonText: form.getAttribute('data-confirm-cancel') || '{{ __("usermanager::usermanager.confirm_cancel") }}', customClass: { confirmButton: 'btn btn-danger', cancelButton: 'btn btn-light' } }).then(function(r) { if (r.isConfirmed) form.submit(); });
            } else if (confirm(text || title)) {
                form.submit();
            }
        });
    });
});
</script>
@if (session('success') || session('error'))
<script>
(function() {
    var msg = @json(session('success') ?? session('error'));
    var isError = @json(session()->has('error'));
    if (msg && typeof Swal !== 'undefined') {
        Swal.fire({ toast: true, position: 'top-end', icon: isError ? 'error' : 'success', title: msg, showConfirmButton: false, timer: 3000, timerProgressBar: true });
    }
})();
</script>
@endif
@endpush
