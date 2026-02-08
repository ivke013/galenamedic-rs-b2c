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
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>{{ __('usermanager::usermanager.permissions_list') }}</h2>
        </div>
        <div class="card-toolbar">
            <button type="button" class="btn btn-light-primary me-3" data-bs-toggle="modal" data-bs-target="#usermanager_help_modal">
                <i class="ki-duotone ki-information-5 fs-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                {{ __('usermanager::usermanager.help.button') }}
            </button>
            <form action="{{ route('admin.permissions.index') }}" method="GET" class="d-flex align-items-center gap-2 me-4" id="permissions-filter-form">
                <input type="text" name="q" class="form-control form-control-solid w-200px" placeholder="{{ __('usermanager::usermanager.search_permissions') }}" value="{{ request('q') }}" />
                @if(request('role'))<input type="hidden" name="role" value="{{ request('role') }}" />@endif
                @if(request('per_page'))<input type="hidden" name="per_page" value="{{ request('per_page') }}" />@endif
                <div class="dropdown">
                    <button type="button" class="btn btn-light-primary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('usermanager::usermanager.role') }}: {{ request('role') ?? __('usermanager::usermanager.filter_all_roles') }}
                    </button>
                    <div class="dropdown-menu py-3 px-4" style="min-width:200px">
                        <a href="{{ route('admin.permissions.index', array_filter(['q' => request('q'), 'per_page' => request('per_page')])) }}" class="dropdown-item {{ !request('role') ? 'active' : '' }}">{{ __('usermanager::usermanager.filter_all_roles') }}</a>
                        @foreach (($roles ?? []) as $roleName => $roleLabel)
                        <a href="{{ route('admin.permissions.index', array_filter(['q' => request('q'), 'role' => $roleName, 'per_page' => request('per_page')])) }}" class="dropdown-item {{ request('role') === $roleName ? 'active' : '' }}">{{ $roleName }}</a>
                        @endforeach
                    </div>
                </div>
                <button type="submit" class="btn btn-light-primary">{{ __('usermanager::usermanager.apply') }}</button>
            </form>
            @can('permissions.create')
            <a href="{{ route('admin.permissions.create') }}" class="btn btn-primary">{{ __('usermanager::usermanager.add_permission') }}</a>
            @endcan
        </div>
    </div>
    <div class="card-body py-4">
        <div class="table-responsive">
            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                <thead>
                    <tr class="fw-bold text-muted">
                        <th class="min-w-150px">{{ __('usermanager::usermanager.group') }}</th>
                        <th class="min-w-200px">{{ __('usermanager::usermanager.permission_name') }}</th>
                        <th class="min-w-100px">{{ __('usermanager::usermanager.guard_name') }}</th>
                        <th class="text-end min-w-100px">{{ __('usermanager::usermanager.actions') }}</th>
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
                        <td class="text-end">
                            @can('permissions.update')
                            <a href="{{ route('admin.permissions.edit', $permission) }}" class="btn btn-sm btn-light btn-active-primary me-2">{{ __('usermanager::usermanager.edit') }}</a>
                            @endcan
                            @can('permissions.delete')
                            <form action="{{ route('admin.permissions.destroy', $permission) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.delete') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_delete_permission') }}" data-confirm-icon="warning" data-confirm-danger="true" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_delete_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-sm btn-light-danger js-confirm-submit">{{ __('usermanager::usermanager.delete') }}</button>
                            </form>
                            @endcan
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
        @if($permissions->hasPages())
        <div class="d-flex justify-content-between align-items-center flex-wrap pt-4">
            <div class="fs-7 text-muted">{{ __('usermanager::usermanager.pagination_showing', ['first' => $permissions->firstItem() ?? 0, 'last' => $permissions->lastItem() ?? 0, 'total' => $permissions->total()]) }}</div>
            <div>{{ $permissions->links('usermanager::pagination.bootstrap-5-links') }}</div>
        </div>
        @endif
    </div>
</div>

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
