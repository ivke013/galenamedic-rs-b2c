@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.roles_list'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.roles_list'), 'url' => null],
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
            @can('roles.create')
            <a href="{{ route('admin.roles.create') }}" class="action-default primary">
                <span>{{ __('usermanager::usermanager.add_new_role') }}</span>
            </a>
            <button type="button" class="action-secondary" data-bs-toggle="modal" data-bs-target="#kt_modal_add_role">{{ __('usermanager::usermanager.add_role') }} (modal)</button>
            @endcan
        </div>
    </div>
</div>

<div class="admin__data-grid-header">
    <div class="admin__data-grid-header-row">
        <div class="admin__control-support-text">
            {{ $roles->total() }} {{ __('usermanager::usermanager.roles_list') }}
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
                        <th>{{ __('usermanager::usermanager.role_name') }}</th>
                        <th>{{ __('usermanager::usermanager.permissions_count') }}</th>
                        <th>{{ __('usermanager::usermanager.users_count') }}</th>
                        <th class="admin__data-grid-actions-cell">{{ __('usermanager::usermanager.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($roles as $role)
                    <tr>
                        <td>
                            <span class="text-gray-800 fw-bold">{{ $role->name }}</span>
                        </td>
                        <td>
                            <span class="badge badge-light-primary">{{ $role->permissions_count ?? $role->permissions->count() }}</span>
                        </td>
                        <td>
                            <span class="text-gray-600">{{ $role->users_count ?? 0 }}</span>
                        </td>
                        <td class="admin__data-grid-actions-cell">
                            <div>
                            @if(($roleHierarchy ?? null)?->canModifyRole(auth()->user(), $role) && auth()->user()?->can('roles.update'))
                            <a href="{{ route('admin.roles.edit', $role) }}" class="admin__action-icon-only" title="{{ __('usermanager::usermanager.edit') }}">
                                <i class="ki-duotone ki-notepad-edit fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </a>
                            <button type="button" class="admin__action-icon-only" title="{{ __('usermanager::usermanager.edit') }} (modal)" data-bs-toggle="modal" data-bs-target="#kt_modal_update_role_{{ $role->id }}">
                                <i class="ki-duotone ki-setting-2 fs-4"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                            @endif
                            @if(($roleHierarchy ?? null)?->canDeleteRole(auth()->user(), $role) && auth()->user()?->can('roles.delete'))
                            <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.delete') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_delete_role') }}" data-confirm-icon="warning" data-confirm-danger="true" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_delete_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="admin__action-icon-only js-confirm-submit" title="{{ __('usermanager::usermanager.delete') }}">
                                    <i class="ki-duotone ki-trash fs-4"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i>
                                </button>
                            </form>
                            @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="text-center py-10 text-muted">{{ __('usermanager::usermanager.no_roles') }}</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
    </div>
</div>

@if($roles->hasPages())
<div class="admin__data-grid-header" style="margin-top: 1rem; padding: 1rem 1.5rem;">
    <div class="admin__data-grid-pager-wrap">
        <span class="admin__control-support-text">{{ __('usermanager::usermanager.pagination_showing', ['first' => $roles->firstItem() ?? 0, 'last' => $roles->lastItem() ?? 0, 'total' => $roles->total()]) }}</span>
        <div>{{ $roles->links('usermanager::pagination.bootstrap-5-links') }}</div>
    </div>
</div>
@endif

{{-- Modal: Add role --}}
@can('roles.create')
<div class="modal fade" id="kt_modal_add_role" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-750px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">{{ __('usermanager::usermanager.add_role') }}</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal" aria-label="Close">
                    <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <div class="modal-body scroll-y mx-5 my-7">
                <form action="{{ route('admin.roles.store') }}" method="POST" class="form">
                    @csrf
                    <div class="d-flex flex-column scroll-y me-n7 pe-7">
                        @include('usermanager::roles.partials.permissions_form', [
                            'permissionsGrouped' => $permissionsGrouped,
                            'selectedPermissions' => old('permissions', []),
                            'nameValue' => old('name'),
                        ])
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-8">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('usermanager::usermanager.discard') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('usermanager::usermanager.submit') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endcan

{{-- Modal: Update role (one per role, samo ako sme da menja) --}}
@can('roles.update')
@foreach ($roles as $role)
@if(($roleHierarchy ?? null)?->canModifyRole(auth()->user(), $role))
<div class="modal fade" id="kt_modal_update_role_{{ $role->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mw-750px">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="fw-bold">{{ __('usermanager::usermanager.update_role') }}</h2>
                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal" aria-label="Close">
                    <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                </div>
            </div>
            <div class="modal-body scroll-y mx-5 my-7">
                <form action="{{ route('admin.roles.update', $role) }}" method="POST" class="form">
                    @csrf
                    @method('PUT')
                    <div class="d-flex flex-column scroll-y me-n7 pe-7">
                        @include('usermanager::roles.partials.permissions_form', [
                            'permissionsGrouped' => $permissionsGrouped,
                            'selectedPermissions' => old('permissions', $role->permissions->pluck('name')->toArray()),
                            'nameValue' => old('name', $role->name),
                        ])
                    </div>
                    <div class="d-flex justify-content-end gap-2 mt-8">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('usermanager::usermanager.discard') }}</button>
                        <button type="submit" class="btn btn-primary">{{ __('usermanager::usermanager.submit') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif
@endforeach
@endcan

@include('usermanager::partials.help-modal', ['section' => 'roles'])
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if (session('open_modal'))
    (function() {
        var openModal = @json(session('open_modal'));
        var el = document.getElementById(openModal === 'add' ? 'kt_modal_add_role' : 'kt_modal_update_role_' + openModal.replace('update_', ''));
        if (el) {
            var modal = typeof bootstrap !== 'undefined' ? new bootstrap.Modal(el) : null;
            if (modal) modal.show();
        }
    })();
    @endif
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
