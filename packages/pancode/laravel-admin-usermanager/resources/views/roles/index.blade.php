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
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2>{{ __('usermanager::usermanager.roles_list') }}</h2>
        </div>
        <div class="card-toolbar">
            <button type="button" class="btn btn-light-primary me-3" data-bs-toggle="modal" data-bs-target="#usermanager_help_modal">
                <i class="ki-duotone ki-information-5 fs-2">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                {{ __('usermanager::usermanager.help.button') }}
            </button>
            @can('roles.create')
            <a href="{{ route('admin.roles.create') }}" class="btn btn-primary">{{ __('usermanager::usermanager.add_new_role') }}</a>
            <button type="button" class="btn btn-light-primary ms-2" data-bs-toggle="modal" data-bs-target="#kt_modal_add_role">{{ __('usermanager::usermanager.add_role') }} (modal)</button>
            @endcan
        </div>
    </div>
    <div class="card-body py-4">
        <div class="table-responsive">
            <table class="table table-row-dashed table-row-gray-300 align-middle gs-0 gy-4">
                <thead>
                    <tr class="fw-bold text-muted">
                        <th class="min-w-150px">{{ __('usermanager::usermanager.role_name') }}</th>
                        <th class="min-w-100px">{{ __('usermanager::usermanager.permissions_count') }}</th>
                        <th class="min-w-100px">{{ __('usermanager::usermanager.users_count') }}</th>
                        <th class="text-end min-w-100px">{{ __('usermanager::usermanager.actions') }}</th>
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
                        <td class="text-end">
                            @if(($roleHierarchy ?? null)?->canModifyRole(auth()->user(), $role) && auth()->user()?->can('roles.update'))
                            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-light btn-active-primary me-2">{{ __('usermanager::usermanager.edit_role_button') }}</a>
                            <button type="button" class="btn btn-sm btn-light btn-active-primary me-2" data-bs-toggle="modal" data-bs-target="#kt_modal_update_role_{{ $role->id }}">{{ __('usermanager::usermanager.edit') }} (modal)</button>
                            @endif
                            @if(($roleHierarchy ?? null)?->canDeleteRole(auth()->user(), $role) && auth()->user()?->can('roles.delete'))
                            <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.delete') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_delete_role') }}" data-confirm-icon="warning" data-confirm-danger="true" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_delete_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                                @csrf
                                @method('DELETE')
                                <button type="button" class="btn btn-sm btn-light-danger js-confirm-submit">{{ __('usermanager::usermanager.delete') }}</button>
                            </form>
                            @endif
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
        @if($roles->hasPages())
        <div class="d-flex justify-content-between align-items-center flex-wrap pt-4">
            <div class="fs-7 text-muted">{{ __('usermanager::usermanager.pagination_showing', ['first' => $roles->firstItem() ?? 0, 'last' => $roles->lastItem() ?? 0, 'total' => $roles->total()]) }}</div>
            <div>{{ $roles->links('usermanager::pagination.bootstrap-5-links') }}</div>
        </div>
        @endif
    </div>
</div>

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
