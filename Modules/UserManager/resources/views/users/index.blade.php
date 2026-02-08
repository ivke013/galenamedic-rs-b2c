@extends('layouts.app')

@push('styles')
<style>
#kt_table_users tbody tr:hover {
    background-color: var(--bs-gray-100);
}
</style>
@endpush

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
    data-bulk-destroy-url="{{ route('admin.users.bulk-destroy') }}" data-bulk-toggle-url="{{ route('admin.users.bulk-toggle-status') }}"
    data-bulk-assign-url="{{ route('admin.users.bulk-assign-role') }}" data-bulk-resend-url="{{ route('admin.users.bulk-resend-verification') }}"
    data-initial-sort="{{ $sortColumn ?? 'created_at' }}" data-initial-sort-dir="{{ $sortDir ?? 'desc' }}"
    data-msg-date-from-future="{{ __('usermanager::usermanager.filter_date_from_future') }}"
    data-msg-date-to-future="{{ __('usermanager::usermanager.filter_date_to_future') }}"
    data-msg-date-to-before-from="{{ __('usermanager::usermanager.filter_date_to_before_from') }}"
    @if (session('success') || session('error')) data-flash-message="{{ e(session('success') ?? session('error')) }}" data-flash-type="{{ session()->has('error') ? 'error' : 'success' }}" @endif>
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
                <button type="button" class="btn btn-light-primary me-3 position-relative" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end" data-kt-user-table-filter="trigger">
                    <i class="ki-duotone ki-filter fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    {{ __('usermanager::usermanager.filter') }}
                    <span class="badge badge-circle badge-primary ms-2 d-none" id="kt_users_filter_badge" data-kt-user-table-filter="badge">0</span>
                </button>
                <!--begin::Menu-->
                <div class="menu menu-sub menu-sub-dropdown w-350px w-md-400px" data-kt-menu="true">
                    <div class="px-7 py-5">
                        <div class="fs-5 text-dark fw-bold">{{ __('usermanager::usermanager.filter_options') }}</div>
                    </div>
                    <div class="separator border-gray-200"></div>
                    <div class="px-7 py-5" data-kt-user-table-filter="form">
                        <div class="mb-8">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.role') }}:</label>
                            <select class="form-select form-select-solid fw-bold" data-kt-select2="true" data-placeholder="{{ __('usermanager::usermanager.select_option') }}" data-allow-clear="true" data-kt-user-table-filter="role" data-hide-search="true">
                                <option></option>
                                @foreach (($roles ?? []) as $roleName => $roleValue)
                                <option value="{{ $roleName }}" @if(request('role') === $roleName) selected @endif>{{ $roleName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-8">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.status') }}:</label>
                            <select class="form-select form-select-solid fw-bold" data-kt-user-table-filter="status" data-hide-search="true">
                                <option value="">{{ __('usermanager::usermanager.filter_all') }}</option>
                                <option value="1" @if(request('status') === '1') selected @endif>{{ __('usermanager::usermanager.status_active') }}</option>
                                <option value="2" @if(request('status') === '2') selected @endif>{{ __('usermanager::usermanager.status_disabled') }}</option>
                                <option value="3" @if(request('status') === '3') selected @endif>{{ __('usermanager::usermanager.status_banned') }}</option>
                            </select>
                        </div>
                        <div class="mb-8">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.filter_email_verification') }}:</label>
                            <select class="form-select form-select-solid fw-bold" data-kt-user-table-filter="email-verification" data-hide-search="true">
                                <option value="">{{ __('usermanager::usermanager.filter_all') }}</option>
                                <option value="verified" @if(request('email_verification') === 'verified') selected @endif>{{ __('usermanager::usermanager.email_verified') }}</option>
                                <option value="not_verified" @if(request('email_verification') === 'not_verified') selected @endif>{{ __('usermanager::usermanager.email_not_verified') }}</option>
                            </select>
                        </div>
                        <div class="mb-8">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.created_at') }}:</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="date" class="form-control form-control-solid fw-bold" data-kt-user-table-filter="created-from" value="{{ request('created_from') }}" />
                                    <span class="form-text fs-7">{{ __('usermanager::usermanager.filter_created_from') }}</span>
                                </div>
                                <div class="col-6">
                                    <input type="date" class="form-control form-control-solid fw-bold" data-kt-user-table-filter="created-to" value="{{ request('created_to') }}" />
                                    <span class="form-text fs-7">{{ __('usermanager::usermanager.filter_created_to') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-5">
                            <span class="text-gray-600 fs-7 d-none" id="kt_users_filter_label" data-kt-user-table-filter="label">{{ __('usermanager::usermanager.filters_active') }}</span>
                            <div class="d-flex">
                                <button type="reset" class="btn btn-light btn-active-light-primary fw-semibold me-2 px-6" data-kt-menu-dismiss="true" data-kt-user-table-filter="reset">{{ __('usermanager::usermanager.reset') }}</button>
                                <button type="button" class="btn btn-primary fw-semibold px-6" data-kt-menu-dismiss="true" data-kt-user-table-filter="filter">{{ __('usermanager::usermanager.apply') }}</button>
                            </div>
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
                @can('users.create')
                <!--begin::Add user-->
                <a href="#" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_add_user">
                    <i class="ki-duotone ki-plus fs-2">
                        <span class="path1"></span>
                        <span class="path2"></span>
                    </i>
                    {{ __('usermanager::usermanager.add_user') }}
                </a>
                <!--end::Add user-->
                @endcan
            </div>
            @if(auth()->user()?->can('users.update') || auth()->user()?->can('users.delete'))
            <!--begin::Bulk toolbar-->
            <div class="d-none flex-wrap gap-2 align-items-center me-3" data-kt-user-table-toolbar="bulk">
                <span class="fw-bold fs-6 text-gray-700" data-usermanager-bulk-count>0 {{ __('usermanager::usermanager.selected') }}</span>
                <button type="button" class="btn btn-light btn-sm js-bulk-deselect">{{ __('usermanager::usermanager.confirm_cancel') }}</button>
                @can('users.update')
                <button type="button" class="btn btn-light-primary btn-sm js-bulk-action" data-bulk-action="disable">{{ __('usermanager::usermanager.bulk_disable') }}</button>
                <button type="button" class="btn btn-light-primary btn-sm js-bulk-action" data-bulk-action="enable">{{ __('usermanager::usermanager.bulk_enable') }}</button>
                <div class="dropdown">
                    <button type="button" class="btn btn-light-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">{{ __('usermanager::usermanager.bulk_assign_role') }}</button>
                    <div class="dropdown-menu py-3">
                        @foreach (($assignableRolesForCreate ?? []) as $roleName => $roleVal)
                        <a href="#" class="dropdown-item js-bulk-assign-role" data-role="{{ $roleName }}">{{ $roleName }}</a>
                        @endforeach
                    </div>
                </div>
                <button type="button" class="btn btn-light-primary btn-sm js-bulk-action" data-bulk-action="resend">{{ __('usermanager::usermanager.bulk_resend_verification') }}</button>
                @endcan
                @can('users.delete')
                <button type="button" class="btn btn-light-danger btn-sm js-bulk-action js-bulk-delete" data-bulk-action="delete">{{ __('usermanager::usermanager.bulk_delete') }}</button>
                @endcan
            </div>
            <!--end::Bulk toolbar-->
            @endif
            <!--end::Toolbar-->
            @can('users.create')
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
                                @include('usermanager::users.partials.role_select', ['assignableRoles' => $assignableRolesForCreate ?? []])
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
            @endcan
        </div>
        <!--end::Card toolbar-->
    </div>
    <!--end::Card header-->
    <!--begin::Card body-->
    <div class="card-body py-4">
        <!--begin::Table-->
        <table class="table table-hover align-middle table-row-dashed fs-6 gy-5" id="kt_table_users">
            <thead>
                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                    @if(auth()->user()?->can('users.update') || auth()->user()?->can('users.delete'))
                    <th class="w-25px">
                        <div class="form-check form-check-sm form-check-custom form-check-solid">
                            <input class="form-check-input" type="checkbox" data-kt-user-table-select="all" />
                        </div>
                    </th>
                    @endif
                    <th class="min-w-50px">{{ __('usermanager::usermanager.avatar') }}</th>
                    <th class="min-w-150px" style="cursor: pointer" data-sort="name" data-kt-users-sort>
                        <span class="d-inline-block">{{ __('usermanager::usermanager.name') }}</span>
                        <span class="sort-icon ms-1 d-none" data-sort-icon></span>
                    </th>
                    <th class="min-w-150px" style="cursor: pointer" data-sort="email" data-kt-users-sort>
                        <span class="d-inline-block">{{ __('usermanager::usermanager.email') }}</span>
                        <span class="sort-icon ms-1 d-none" data-sort-icon></span>
                    </th>
                    <th class="min-w-100px" style="cursor: pointer" data-sort="role" data-kt-users-sort>
                        <span class="d-inline-block">{{ __('usermanager::usermanager.role') }}</span>
                        <span class="sort-icon ms-1 d-none" data-sort-icon></span>
                    </th>
                    <th class="min-w-100px" style="cursor: pointer" data-sort="status" data-kt-users-sort>
                        <span class="d-inline-block">{{ __('usermanager::usermanager.status') }}</span>
                        <span class="sort-icon ms-1 d-none" data-sort-icon></span>
                    </th>
                    <th class="min-w-100px text-center" style="cursor: pointer" data-sort="email_verified_at" data-kt-users-sort>
                        <span class="d-inline-block">{{ __('usermanager::usermanager.email_verified') }}</span>
                        <span class="sort-icon ms-1 d-none" data-sort-icon></span>
                    </th>
                    <th class="min-w-150px" style="cursor: pointer" data-sort="last_login" data-kt-users-sort>
                        <span class="d-inline-block">{{ __('usermanager::usermanager.last_login') }}</span>
                        <span class="sort-icon ms-1 d-none" data-sort-icon></span>
                    </th>
                    <th class="min-w-100px" style="cursor: pointer" data-sort="created_at" data-kt-users-sort>
                        <span class="d-inline-block">{{ __('usermanager::usermanager.created_at') }}</span>
                        <span class="sort-icon ms-1 d-none" data-sort-icon></span>
                    </th>
                    <th class="text-end min-w-100px">{{ __('usermanager::usermanager.actions') }}</th>
                </tr>
            </thead>
            <tbody id="kt_users_table_tbody" class="text-gray-600 fw-semibold">
                @include('usermanager::users.partials.table_rows')
            </tbody>
        </table>
        <!--end::Table-->
        <div id="kt_users_pagination" class="w-100 mt-4 pt-4 border-top d-flex flex-column flex-sm-row align-items-center justify-content-between gap-2">
            <p id="kt_users_pagination_summary" class="small text-muted mb-0">
                {{ __('usermanager::usermanager.pagination_showing', ['first' => $users->firstItem() ?? 0, 'last' => $users->lastItem() ?? 0, 'total' => $users->total()]) }}
            </p>
            <div id="kt_users_pagination_links">
                @if ($users->hasPages())
                    {!! $users->links('usermanager::pagination.bootstrap-5-links') !!}
                @endif
            </div>
        </div>
    </div>
    <!--end::Card body-->
</div>
<!--end::Card-->
@endsection

@push('scripts')
<script src="{{ asset('modules/usermanager/js/utils/debounce.js') }}"></script>
<script src="{{ asset('modules/usermanager/js/flash-toast.js') }}"></script>
<script src="{{ asset('modules/usermanager/js/users/list.js') }}"></script>
@endpush
