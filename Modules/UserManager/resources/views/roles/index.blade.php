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
<div class="container-xxl">
    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-5 g-xl-9">
        @foreach ($roles as $role)
        <div class="col">
            <div class="card card-flush h-md-100">
                <div class="card-header">
                    <div class="card-title">
                        <h2 class="fs-4 fw-bold mb-0">{{ $role->name }}</h2>
                    </div>
                </div>
                <div class="card-body pt-1">
                    @if (isset($role->users_count))
                    <div class="fw-bold text-gray-600 mb-4">{{ __('usermanager::usermanager.total_users_with_role', ['count' => $role->users_count]) }}</div>
                    @endif
                    <div class="d-flex flex-column text-gray-600">
                        @php
                            $permLabels = $role->permissions->take(5)->map(fn ($p) => \Illuminate\Support\Arr::get(trans('usermanager::usermanager.permission_labels'), $p->name) ?? $p->name);
                            $more = $role->permissions_count - 5;
                        @endphp
                        @foreach ($permLabels as $label)
                        <div class="d-flex align-items-center py-2">
                            <span class="bullet bg-primary me-3"></span>
                            <span>{{ $label }}</span>
                        </div>
                        @endforeach
                        @if ($more > 0)
                        <div class="d-flex align-items-center py-2">
                            <span class="bullet bg-primary me-3"></span>
                            <em>{{ __('usermanager::usermanager.and_more', ['count' => $more]) }}</em>
                        </div>
                        @endif
                        @if ($role->permissions->isEmpty())
                        <div class="d-flex align-items-center py-2 text-muted">
                            <em>{{ __('usermanager::usermanager.no_permissions') }}</em>
                        </div>
                        @endif
                    </div>
                </div>
                <div class="card-footer flex-wrap pt-0">
                    @if(($roleHierarchy ?? null)?->canModifyRole(auth()->user(), $role) && auth()->user()?->can('roles.update'))
                    <button type="button" class="btn btn-light btn-active-primary my-1 me-2" data-bs-toggle="modal" data-bs-target="#kt_modal_update_role_{{ $role->id }}">{{ __('usermanager::usermanager.edit_role_button') }}</button>
                    @endif
                    @if(($roleHierarchy ?? null)?->canDeleteRole(auth()->user(), $role) && auth()->user()?->can('roles.delete'))
                    <form action="{{ route('admin.roles.destroy', $role) }}" method="POST" class="d-inline my-1 js-confirm-form" data-confirm-title="{{ __('usermanager::usermanager.delete') }}" data-confirm-text="{{ __('usermanager::usermanager.confirm_delete_role') }}" data-confirm-icon="warning" data-confirm-danger="true" data-confirm-confirm="{{ __('usermanager::usermanager.confirm_delete_yes') }}" data-confirm-cancel="{{ __('usermanager::usermanager.confirm_cancel') }}">
                        @csrf
                        @method('DELETE')
                        <button type="button" class="btn btn-light-danger btn-sm js-confirm-submit">{{ __('usermanager::usermanager.delete') }}</button>
                    </form>
                    @endif
                </div>
            </div>
        </div>
        @endforeach

        @can('roles.create')
        <div class="col">
            <div class="card h-md-100">
                <div class="card-body d-flex flex-center">
                    <button type="button" class="btn btn-clear d-flex flex-column flex-center" data-bs-toggle="modal" data-bs-target="#kt_modal_add_role">
                        <i class="ki-duotone ki-plus-square fs-3x text-gray-400 mb-5">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        <span class="fw-bold fs-5 text-gray-600 text-hover-primary">{{ __('usermanager::usermanager.add_new_role') }}</span>
                    </button>
                </div>
            </div>
        </div>
        @endcan
    </div>

    @if ($roles->isEmpty() && !auth()->user()?->can('roles.create'))
    <div class="text-center py-10 text-muted">{{ __('usermanager::usermanager.no_roles') }}</div>
    @endif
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
