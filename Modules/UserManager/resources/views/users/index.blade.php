@extends('layouts.app')

@push('styles')
<style>
#kt_table_users tbody tr:hover {
    background-color: #f8f8f8;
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
@php
    $exportBase = route('admin.users.export');
    $exportParams = array_filter([
        'q' => request('q'),
        'role' => request('role'),
        'status' => request('status'),
        'email_verification' => request('email_verification'),
        'created_from' => request('created_from'),
        'created_to' => request('created_to'),
        'trashed' => request('trashed', ''),
    ]);
@endphp

<div class="page-main-actions">
    <div class="page-actions">
        <div class="page-actions-left"></div>
        <div class="page-actions-buttons">
            <div class="actions-split">
                <button type="button" class="action-secondary" onclick="this.closest('.actions-split').classList.toggle('show')">
                    <span>{{ __('usermanager::usermanager.export') }}</span>
                </button>
                <button type="button" class="action-toggle" style="background:#514943;border-color:#514943;color:#fff;border-left:1px solid rgba(255,255,255,0.2);" onclick="this.closest('.actions-split').classList.toggle('show')"></button>
                <ul class="dropdown-menu">
                    <li><a href="{{ $exportBase . '?' . http_build_query(array_merge($exportParams, ['format' => 'excel'])) }}" class="item">{{ __('usermanager::usermanager.export_excel') }}</a></li>
                    <li><a href="{{ $exportBase . '?' . http_build_query(array_merge($exportParams, ['format' => 'csv'])) }}" class="item">{{ __('usermanager::usermanager.export_csv') }}</a></li>
                    <li><a href="{{ $exportBase . '?' . http_build_query(array_merge($exportParams, ['format' => 'pdf'])) }}" class="item">{{ __('usermanager::usermanager.export_pdf') }}</a></li>
                </ul>
            </div>
            @can('users.create')
            <a href="{{ route('admin.users.create') }}" class="action-default primary">
                <span>{{ __('usermanager::usermanager.add_user') }}</span>
            </a>
            @endcan
        </div>
    </div>
</div>

{{-- Search & Filter row --}}
<div class="admin__data-grid-header" data-usermanager-users-list
    data-search-url="{{ route('admin.users.index') }}"
    data-export-url="{{ route('admin.users.export') }}"
    data-initial-sort="{{ $sortColumn ?? 'created_at' }}"
    data-initial-sort-dir="{{ $sortDir ?? 'desc' }}"
    @if (session('success') || session('error')) data-flash-message="{{ e(session('success') ?? session('error')) }}" data-flash-type="{{ session()->has('error') ? 'error' : 'success' }}" @endif>
    <div class="admin__data-grid-header-row">
        <div class="d-flex flex-wrap gap-2 align-items-center" style="flex: 1;">
            <div class="admin__form-field" style="margin: 0; min-width: 14rem;">
                <label class="admin__form-field-label">{{ __('usermanager::usermanager.search_users') }}</label>
                <input type="text" id="kt_users_search_input" class="admin__control-text" placeholder="{{ __('usermanager::usermanager.search_users') }}" value="{{ request('q') }}" autocomplete="off" />
            </div>
            <div class="admin__form-field" style="margin: 0;">
                <button type="button" class="action-secondary" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end" data-kt-user-table-filter="trigger">
                    {{ __('usermanager::usermanager.filter') }}
                    <span class="badge badge-circle badge-primary ms-2 d-none" id="kt_users_filter_badge" data-kt-user-table-filter="badge">0</span>
                </button>
                <div class="menu menu-sub menu-sub-dropdown w-350px w-md-400px" data-kt-menu="true">
                    <div class="px-7 py-5">
                        <div class="fs-5 text-dark fw-bold">{{ __('usermanager::usermanager.filter_options') }}</div>
                    </div>
                    <div class="separator border-gray-200"></div>
                    <div class="px-7 py-5" data-kt-user-table-filter="form">
                        <div class="mb-4">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.role') }}:</label>
                            <select class="admin__control-select fw-bold" data-kt-user-table-filter="role">
                                <option value=""></option>
                                @foreach (($roles ?? []) as $roleName => $roleValue)
                                <option value="{{ $roleName }}" @if(request('role') === $roleName) selected @endif>{{ $roleName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.status') }}:</label>
                            <select class="admin__control-select fw-bold" data-kt-user-table-filter="status">
                                <option value="">{{ __('usermanager::usermanager.filter_all') }}</option>
                                <option value="1" @if(request('status') === '1') selected @endif>{{ __('usermanager::usermanager.status_active') }}</option>
                                <option value="2" @if(request('status') === '2') selected @endif>{{ __('usermanager::usermanager.status_disabled') }}</option>
                                <option value="3" @if(request('status') === '3') selected @endif>{{ __('usermanager::usermanager.status_banned') }}</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.filter_deleted') }}:</label>
                            <select class="admin__control-select fw-bold" data-kt-user-table-filter="trashed">
                                <option value="" @if(request('trashed') === '') selected @endif>{{ __('usermanager::usermanager.filter_active_only') }}</option>
                                <option value="with" @if(request('trashed') === 'with') selected @endif>{{ __('usermanager::usermanager.filter_include_deleted') }}</option>
                                <option value="only" @if(request('trashed') === 'only') selected @endif>{{ __('usermanager::usermanager.filter_deleted_only') }}</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.filter_email_verification') }}:</label>
                            <select class="admin__control-select fw-bold" data-kt-user-table-filter="email-verification">
                                <option value="">{{ __('usermanager::usermanager.filter_all') }}</option>
                                <option value="verified" @if(request('email_verification') === 'verified') selected @endif>{{ __('usermanager::usermanager.email_verified') }}</option>
                                <option value="not_verified" @if(request('email_verification') === 'not_verified') selected @endif>{{ __('usermanager::usermanager.email_not_verified') }}</option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fs-6 fw-semibold">{{ __('usermanager::usermanager.created_at') }}:</label>
                            <div class="row g-2">
                                <div class="col-6">
                                    <input type="date" class="admin__control-text" data-kt-user-table-filter="created-from" value="{{ request('created_from') }}" />
                                    <span class="form-text fs-7">{{ __('usermanager::usermanager.filter_created_from') }}</span>
                                </div>
                                <div class="col-6">
                                    <input type="date" class="admin__control-text" data-kt-user-table-filter="created-to" value="{{ request('created_to') }}" />
                                    <span class="form-text fs-7">{{ __('usermanager::usermanager.filter_created_to') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between gap-2 mt-3">
                            <button type="reset" class="action-tertiary" data-kt-menu-dismiss="true" data-kt-user-table-filter="reset">{{ __('usermanager::usermanager.reset') }}</button>
                            <button type="button" class="action-secondary" data-kt-menu-dismiss="true" data-kt-user-table-filter="filter">{{ __('usermanager::usermanager.apply') }}</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="admin__control-support-text" id="kt_users_pagination_summary">
            {{ __('usermanager::usermanager.pagination_showing', ['first' => $users->firstItem() ?? 0, 'last' => $users->lastItem() ?? 0, 'total' => $users->total()]) }}
        </div>
    </div>
</div>

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
        {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
        {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="admin__data-grid">
    <div class="admin__data-grid-wrapper">
        <table class="table table-hover align-middle admin__data-grid-table" id="kt_table_users">
            <thead>
                <tr>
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
                    <th class="admin__data-grid-actions-cell">{{ __('usermanager::usermanager.actions') }}</th>
                </tr>
            </thead>
            <tbody id="kt_users_table_tbody">
                @include('usermanager::users.partials.table_rows')
            </tbody>
        </table>
    </div>
</div>

<div id="kt_users_pagination" class="admin__data-grid-header mt-3">
    <div class="admin__data-grid-pager-wrap">
        <div id="kt_users_pagination_links">
            @if ($users->hasPages())
                {!! $users->links('usermanager::pagination.bootstrap-5-links') !!}
            @endif
        </div>
    </div>
</div>

@include('usermanager::partials.help-modal', ['section' => 'users'])
@endsection

@push('scripts')
<script src="{{ asset('modules/usermanager/js/utils/debounce.js') }}"></script>
<script src="{{ asset('modules/usermanager/js/flash-toast.js') }}"></script>
<script src="{{ asset('modules/usermanager/js/users/list.js') }}"></script>
@endpush
