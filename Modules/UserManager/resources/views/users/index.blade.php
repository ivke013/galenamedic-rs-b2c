@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => __('usermanager::usermanager.users_list'),
    'breadcrumbs' => [
        ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
        ['label' => __('usermanager::usermanager.users_list'), 'url' => null],
    ],
])
@endsection

@section('content')
<!--begin::Card-->
<div class="card" data-usermanager-users-list data-search-url="{{ route('admin.users.index') }}" data-export-url="{{ route('admin.users.export') }}"
    data-bulk-toggle-url="{{ route('admin.users.bulk.toggle-status') }}"
    data-bulk-assign-role-url="{{ route('admin.users.bulk.assign-role') }}"
    data-bulk-resend-url="{{ route('admin.users.bulk.resend-verification') }}"
    data-bulk-destroy-url="{{ route('admin.users.bulk.destroy') }}">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-6">
        <!--begin::Card title-->
        <div class="card-title">
            <!--begin::Search-->
            <div class="d-flex align-items-center position-relative my-1">
                <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-5">
                    <span class="path1"></span>
                    <span class="path2"></span>
                </i>
                <input type="text" id="kt_users_search_input" class="form-control form-control-solid w-250px ps-13" placeholder="{{ __('usermanager::usermanager.search_users') }}" value="{{ request('q') }}" autocomplete="off" />
                <span id="kt_users_search_spinner" class="position-absolute top-50 end-0 translate-middle-y me-5 d-none">
                    <span class="spinner-border spinner-border-sm text-gray-500"></span>
                </span>
            </div>
            <!--end::Search-->
        </div>
        <!--end::Card title-->
        <!--begin::Card toolbar-->
        <div class="card-toolbar">
            <!--begin::Toolbar-->
            <div class="d-flex justify-content-end" data-kt-user-table-toolbar="base">
                <!--begin::Filter-->
                <button type="button" class="btn btn-light-primary me-3" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                    <i class="ki-duotone ki-filter fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    {{ __('usermanager::usermanager.filter') }}
                </button>
                <!--begin::Menu-->
                <div class="menu menu-sub menu-sub-dropdown w-300px w-md-325px" data-kt-menu="true">
                    <div class="px-7 py-5">
                        <div class="fs-5 text-dark fw-bold">{{ __('usermanager::usermanager.filter_options') }}</div>
                    </div>
                    <div class="separator border-gray-200"></div>
                    <div class="px-7 py-5" data-kt-user-table-filter="form">
                        <div class="mb-10">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.role') }}:</label>
                            <select class="form-select form-select-solid fw-bold" data-kt-select2="true" data-placeholder="{{ __('usermanager::usermanager.select_option') }}" data-allow-clear="true" data-kt-user-table-filter="role" data-hide-search="true">
                                <option></option>
                                @foreach (($roles ?? []) as $roleName => $roleValue)
                                <option value="{{ $roleName }}">{{ $roleName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-10">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.two_step') }}:</label>
                            <select class="form-select form-select-solid fw-bold" data-kt-select2="true" data-placeholder="{{ __('usermanager::usermanager.select_option') }}" data-allow-clear="true" data-kt-user-table-filter="two-step" data-hide-search="true">
                                <option></option>
                                <option value="1">{{ __('usermanager::usermanager.enabled') }}</option>
                            </select>
                        </div>
                        <div class="d-flex justify-content-end">
                            <button type="reset" class="btn btn-light btn-active-light-primary fw-semibold me-2 px-6" data-kt-menu-dismiss="true" data-kt-user-table-filter="reset">{{ __('usermanager::usermanager.reset') }}</button>
                            <button type="button" class="btn btn-primary fw-semibold px-6" data-kt-menu-dismiss="true" data-kt-user-table-filter="filter">{{ __('usermanager::usermanager.apply') }}</button>
                        </div>
                    </div>
                </div>
                <!--end::Menu-->
                <!--end::Filter-->
                <!--begin::Export-->
                <div class="d-flex align-items-center me-3" data-usermanager-export-wrap>
                    <button type="button" class="btn btn-light-primary" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                        <i class="ki-duotone ki-exit-up fs-2">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        {{ __('usermanager::usermanager.export') }}
                        <i class="ki-duotone ki-down fs-5 ms-1">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                    </button>
                    <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-150px py-4" data-kt-menu="true">
                        <div class="menu-item px-3">
                            <a href="#" class="menu-link px-3" data-usermanager-export="excel">{{ __('usermanager::usermanager.export_excel') }}</a>
                        </div>
                        <div class="menu-item px-3">
                            <a href="#" class="menu-link px-3" data-usermanager-export="csv">{{ __('usermanager::usermanager.export_csv') }}</a>
                        </div>
                        <div class="menu-item px-3">
                            <a href="#" class="menu-link px-3" data-usermanager-export="pdf">{{ __('usermanager::usermanager.export_pdf') }}</a>
                        </div>
                    </div>
                </div>
                <!--end::Export-->
                <!--begin::Add user-->
                <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_add_user">
                    <i class="ki-duotone ki-plus fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    {{ __('usermanager::usermanager.add_user') }}
                </a>
                <!--end::Add user-->
            </div>
            <!--end::Toolbar-->
            <!--begin::Group actions-->
            <div class="d-flex justify-content-end align-items-center d-none" data-kt-user-table-toolbar="selected">
                <div class="fw-bold me-5">
                    <span class="me-2" data-kt-user-table-select="selected_count">0</span>{{ __('usermanager::usermanager.selected') }}
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-light-primary" data-usermanager-bulk="disable">
                        <i class="ki-duotone ki-lock fs-5">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        {{ __('usermanager::usermanager.bulk_disable') }}
                    </button>
                    <button type="button" class="btn btn-light-primary" data-usermanager-bulk="enable">
                        <i class="ki-duotone ki-unlock fs-5">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        {{ __('usermanager::usermanager.bulk_enable') }}
                    </button>
                    <div class="d-inline-block me-2" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                        <button type="button" class="btn btn-light-primary">
                            {{ __('usermanager::usermanager.bulk_assign_role') }}
                            <i class="ki-duotone ki-down fs-5 ms-1">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>
                        <div class="menu menu-sub menu-sub-dropdown menu-column w-200px py-4" data-kt-menu="true">
                            @foreach (($roles ?? []) as $roleName => $roleValue)
                            <div class="menu-item px-3">
                                <a href="#" class="menu-link px-3" data-usermanager-bulk="assign-role" data-role="{{ $roleName }}">{{ $roleName }}</a>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    <button type="button" class="btn btn-light-warning" data-usermanager-bulk="resend-verification">
                        <i class="ki-duotone ki-sms fs-5">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        {{ __('usermanager::usermanager.bulk_resend_verification') }}
                    </button>
                    <button type="button" class="btn btn-danger" data-kt-user-table-select="delete_selected">{{ __('usermanager::usermanager.delete_selected') }}</button>
                </div>
            </div>
            <!--end::Group actions-->
            <!--begin::Modal - Add User-->
            <div class="modal fade" id="kt_modal_add_user" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <div class="modal-header" id="kt_modal_add_user_header">
                            <h2 class="fw-bold">{{ __('usermanager::usermanager.add_user') }}</h2>
                            <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </div>
                        </div>
                        <div class="modal-body scroll-y mx-5 mx-xl-15 my-7">
                            <form id="kt_modal_add_user_form" class="form" action="{{ route('admin.users.store') }}" method="POST">
                                @csrf
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.name') }}</label>
                                    <input type="text" name="name" class="form-control form-control-solid" placeholder="{{ __('usermanager::usermanager.name') }}" required />
                                </div>
                                <div class="fv-row mb-7">
                                    <label class="required fw-semibold fs-6 mb-2">{{ __('usermanager::usermanager.email') }}</label>
                                    <input type="email" name="email" class="form-control form-control-solid" placeholder="{{ __('usermanager::usermanager.email') }}" required />
                                </div>
                                <div class="mb-7">
                                    <label class="required fw-semibold fs-6 mb-5">{{ __('usermanager::usermanager.role') }}</label>
                                    <select name="role" class="form-select form-select-solid fw-bold" data-control="select2" data-placeholder="{{ __('usermanager::usermanager.select_role') }}" data-hide-search="true" required>
                                        <option></option>
                                        @foreach (($roles ?? []) as $roleName => $roleValue)
                                        <option value="{{ $roleName }}">{{ $roleName }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="text-center pt-15">
                                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">{{ __('usermanager::usermanager.discard') }}</button>
                                    <button type="submit" class="btn btn-primary">
                                        <span class="indicator-label">{{ __('usermanager::usermanager.submit') }}</span>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <!--end::Modal - Add User-->
        </div>
        <!--end::Card toolbar-->
    </div>
    <!--end::Card header-->
    <!--begin::Card body-->
    <div class="card-body py-4">
        <!--begin::Table-->
        <table class="table align-middle table-row-dashed fs-6 gy-5" id="kt_table_users">
            <thead>
                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                    <th class="w-10px pe-2">
                        <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                            <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#kt_table_users .form-check-input" value="1" />
                        </div>
                    </th>
                    <th class="min-w-50px">{{ __('usermanager::usermanager.avatar') }}</th>
                    <th class="min-w-150px">{{ __('usermanager::usermanager.name') }}</th>
                    <th class="min-w-150px">{{ __('usermanager::usermanager.email') }}</th>
                    <th class="min-w-100px">{{ __('usermanager::usermanager.role') }}</th>
                    <th class="min-w-100px">{{ __('usermanager::usermanager.status') }}</th>
                    <th class="min-w-100px text-center">{{ __('usermanager::usermanager.email_verified') }}</th>
                    <th class="min-w-150px">{{ __('usermanager::usermanager.last_login') }}</th>
                    <th class="min-w-100px">{{ __('usermanager::usermanager.created_at') }}</th>
                    <th class="text-end min-w-100px">{{ __('usermanager::usermanager.actions') }}</th>
                </tr>
            </thead>
            <tbody id="kt_users_table_tbody" class="text-gray-600 fw-semibold">
                @include('usermanager::users.partials.table_rows')
            </tbody>
        </table>
        <!--end::Table-->
        <div id="kt_users_pagination" class="d-flex justify-content-end mt-4">
            @if ($users->hasPages())
                {!! $users->links() !!}
            @endif
        </div>
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->
@endsection

@push('scripts')
@php
    $bulkMessages = [
        'confirm_bulk_disable' => __('usermanager::usermanager.confirm_bulk_disable'),
        'confirm_bulk_enable' => __('usermanager::usermanager.confirm_bulk_enable'),
        'confirm_bulk_assign_role' => __('usermanager::usermanager.confirm_bulk_assign_role'),
        'confirm_bulk_resend_verification' => __('usermanager::usermanager.confirm_bulk_resend_verification'),
        'confirm_bulk_delete' => __('usermanager::usermanager.confirm_bulk_delete'),
        'bulk_success' => __('usermanager::usermanager.bulk_success'),
        'bulk_resend_sent' => __('usermanager::usermanager.bulk_resend_sent'),
    ];
@endphp
<script>
window.UserManagerBulkMessages = @json($bulkMessages);
</script>
<script src="{{ asset('modules/usermanager/js/utils/debounce.js') }}"></script>
<script src="{{ asset('modules/usermanager/js/users/list.js') }}"></script>
@if (session('success') || session('error'))
<script>
(function() {
    var msg = @json(session('success') ?? session('error'));
    var isError = @json(session()->has('error'));
    if (msg && typeof Swal !== 'undefined') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: isError ? 'error' : 'success',
            title: msg,
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true
        });
    }
})();
</script>
@endif
@endpush
