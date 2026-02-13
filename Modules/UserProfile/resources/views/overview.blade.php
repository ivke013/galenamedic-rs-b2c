@extends('layouts.app')

@section('toolbar')
@include('partials.toolbar', [
    'title' => !empty($editingOtherUser) || !empty($viewUserMode)
        ? __('userprofile::userprofile.page_title_profile_of', ['name' => $user->full_name])
        : __('userprofile::userprofile.page_title_my_profile'),
    'breadcrumbs' => !empty($editingOtherUser) || !empty($viewUserMode)
        ? [
            ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
            ['label' => __('usermanager::usermanager.users_list'), 'url' => route('admin.users.index')],
            ['label' => $user->full_name, 'url' => route('admin.users.show', $user)],
            ['label' => __('userprofile::userprofile.breadcrumb_profile'), 'url' => null],
        ]
        : [
            ['label' => __('admin.user_management'), 'url' => route('admin.users.index')],
            ['label' => __('userprofile::userprofile.page_title_my_profile'), 'url' => null],
        ],
])
@endsection

@section('content')
<div id="kt_content_container" class="container-xxl" @if(!empty($viewUserMode)) data-user-profile-view-only="true" @endif>
	@if(!empty($viewUserMode))
	<div class="alert alert-dismissible bg-light-primary border border-primary border-dashed d-flex flex-column flex-sm-row p-5 mb-5">
		<i class="ki-duotone ki-information-5 fs-2hx text-primary me-4 mb-2 mb-sm-0"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
		<div class="d-flex flex-column pe-0 pe-sm-10">
			<h5 class="mb-1">{{ __('userprofile::userprofile.general.view_only_notice') }}</h5>
			<span>{{ __('userprofile::userprofile.general.view_only_hint') }}</span>
		</div>
		<a href="{{ route('admin.users.index') }}" class="btn btn-primary ms-sm-auto mt-2 mt-sm-0">{{ __('userprofile::userprofile.general.back_to_user') }}</a>
	</div>
	@endif
	<!--begin::Navbar-->
	<div class="card mb-5 mb-xl-10">
		<div class="card-body pt-9 pb-0">
			<!--begin::Details-->
			<div class="d-flex flex-wrap flex-sm-nowrap">
				<!--begin: Pic-->
				<div class="me-7 mb-4">
					<div id="user-profile-avatar-symbol" class="symbol symbol-100px symbol-lg-160px symbol-fixed position-relative">
						@if($user->avatar)
							<img src="{{ asset($user->avatar) }}" alt="avatar" />
						@else
							<span class="symbol-label bg-light-primary text-primary fs-2hx fw-bold">{{ $user->initials }}</span>
						@endif
						<div class="position-absolute translate-middle bottom-0 start-100 mb-6 rounded-circle border border-4 border-body h-20px w-20px {{ $userIsOnline ? 'bg-success' : 'bg-secondary' }}" title="{{ $userIsOnline ? __('userprofile::userprofile.general.online') : __('userprofile::userprofile.general.offline') }}"></div>
					</div>
				</div>
				<!--end::Pic-->
				<!--begin::Info-->
				<div class="flex-grow-1">
					<div class="d-flex justify-content-between align-items-start flex-wrap mb-2">
						<div class="d-flex flex-column">
							<div class="d-flex align-items-center mb-2">
								<a id="user-profile-full-name" href="#" class="text-gray-900 text-hover-primary fs-2 fw-bold me-1">{{ $user->full_name ?: __('userprofile::userprofile.general.default_name') }}</a>
								<a href="#" title="{{ $user->email_verified_at ? __('userprofile::userprofile.general.verified_title') : __('userprofile::userprofile.general.not_verified_title') }}"><i class="ki-duotone ki-verify fs-1 {{ $user->email_verified_at ? 'text-success' : 'text-warning' }}"><span class="path1"></span><span class="path2"></span></i></a>
							</div>
							<div class="d-flex flex-wrap fw-semibold fs-6 mb-4 pe-2">
								<a href="#" class="d-flex align-items-center text-gray-400 text-hover-primary me-5 mb-2">
									<i class="ki-duotone ki-profile-circle fs-4 me-1"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i><span id="user-profile-view-roles">{{ $user->getRoleNames()->isNotEmpty() ? $user->getRoleNames()->implode(', ') : '—' }}</span>
								</a>
								<a id="user-profile-email" href="#" class="d-flex align-items-center text-gray-400 text-hover-primary mb-2">
									<i class="ki-duotone ki-sms fs-4"><span class="path1"></span><span class="path2"></span></i><span id="user-profile-email-text">{{ $user->email ?? '—' }}</span>
								</a>
								<div class="d-flex align-items-center fs-9 {{ $userIsOnline ? 'text-success' : 'text-gray-500' }} ms-3 mt-1">
									<span class="bullet bullet-dot {{ $userIsOnline ? 'bg-success' : 'bg-secondary' }} me-1"></span>{{ $userIsOnline ? __('userprofile::userprofile.general.online') : __('userprofile::userprofile.general.offline') }}
								</div>
							</div>
						</div>
						<div class="d-flex my-4 gap-2">
							@if(!empty($editingOtherUser))
								<a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light">{{ __('userprofile::userprofile.general.back_to_user') }}</a>
							@endif
							@if(!empty($viewUserMode))
								<a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-light-primary">{{ __('userprofile::userprofile.general.back_to_user') }}</a>
							@else
								<button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#kt_modal_edit_profile">{{ __('userprofile::userprofile.general.edit_profile') }}</button>
							@endif
						</div>
					</div>
					<div class="d-flex flex-wrap flex-stack">
						<div class="d-flex flex-column flex-grow-1 pe-8">
							<div class="d-flex flex-wrap">
								<div class="border border-gray-300 border-dashed rounded min-w-125px py-3 px-4 me-6 mb-3" data-bs-toggle="tooltip" data-bs-placement="bottom" data-bs-boundary="window" title="{{ $activityCountLast7Days === 1 ? __('userprofile::userprofile.general.activity_count_one') : __('userprofile::userprofile.general.activity_count_many', ['count' => $activityCountLast7Days]) }}">
									<div class="d-flex align-items-center">
										<i class="ki-duotone ki-arrow-up fs-3 text-success me-2"><span class="path1"></span><span class="path2"></span></i>
										<div class="fs-2 fw-bold">{{ $activityCountLast7Days }}</div>
									</div>
									<div class="fw-semibold fs-6 text-gray-400">{{ __('userprofile::userprofile.general.activity') }}</div>
								</div>
							</div>
						</div>
						<div class="d-flex align-items-center w-200px w-sm-300px flex-column mt-3">
							<div class="d-flex justify-content-between w-100 mt-auto mb-2">
								<span class="fw-semibold fs-6 text-gray-400">{{ __('userprofile::userprofile.general.profile_completion') }}</span>
								<span class="fw-bold fs-6">{{ $profileCompletionPercent }}%</span>
							</div>
							<div class="h-5px mx-3 w-100 bg-light mb-3">
								<div class="bg-success rounded h-5px" role="progressbar" style="width: {{ $profileCompletionPercent }}%;" aria-valuenow="{{ $profileCompletionPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
							</div>
						</div>
					</div>
				</div>
			</div>
			<!--end::Details-->
			<!--begin::Navs-->
			<ul class="nav nav-stretch nav-line-tabs nav-line-tabs-2x border-transparent fs-5 fw-bold" role="tablist">
				<li class="nav-item mt-2" role="presentation">
					<a class="nav-link text-active-primary ms-0 me-10 py-5 active" data-bs-toggle="tab" href="#tab-pregled" role="tab">{{ __('userprofile::userprofile.tabs.overview') }}</a>
				</li>
				<li class="nav-item mt-2" role="presentation">
					<a class="nav-link text-active-primary ms-0 me-10 py-5" data-bs-toggle="tab" href="#tab-podesavanja" role="tab">{{ __('userprofile::userprofile.tabs.settings') }}</a>
				</li>
				<li class="nav-item mt-2" role="presentation">
					<a class="nav-link text-active-primary ms-0 me-10 py-5" data-bs-toggle="tab" href="#tab-aktivnost" role="tab">{{ __('userprofile::userprofile.tabs.activity') }}</a>
				</li>
				<li class="nav-item mt-2" role="presentation">
					<a class="nav-link text-active-primary ms-0 me-10 py-5" data-bs-toggle="tab" href="#tab-bezbednost" role="tab">{{ __('userprofile::userprofile.tabs.security') }}</a>
				</li>
			</ul>
		</div>
	</div>
	<!--end::Navbar-->
	<!--begin::Tab content-->
	<div class="tab-content">
		<!--begin::Tab Pregled-->
		<div class="tab-pane fade show active" id="tab-pregled" role="tabpanel">
	<!--begin::Profile Details-->
	<div class="card mb-5 mb-xl-10" id="kt_profile_details_view">
		<div class="card-header">
			<div class="card-title m-0">
				<h3 class="fw-bold m-0">{{ __('userprofile::userprofile.profile.details_title') }}</h3>
			</div>
		</div>
		<div class="card-body p-9">
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.full_name_label') }}</label>
				<div class="col-lg-8">
					<span id="user-profile-view-full-name" class="fw-bold fs-6 text-gray-800">{{ $user->full_name ?: '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.email') }}</label>
				<div class="col-lg-8 d-flex align-items-center flex-wrap gap-2">
					<span id="user-profile-view-email" class="fw-bold fs-6 text-gray-800">{{ $user->email ?? '—' }}</span>
					@if($user->email_verified_at)
						<span class="badge badge-light-success">{{ __('userprofile::userprofile.profile.verified_badge') }}</span>
					@else
						<span class="badge badge-light-warning">{{ __('userprofile::userprofile.profile.not_verified_badge') }}</span>
					@endif
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.address') }}</label>
				<div class="col-lg-8">
					<span id="user-profile-view-address" class="fw-bold fs-6 text-gray-800">{{ $user->address ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.city') }}</label>
				<div class="col-lg-8">
					<span id="user-profile-view-city" class="fw-bold fs-6 text-gray-800">{{ $user->city ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.zip_code') }}</label>
				<div class="col-lg-8">
					<span id="user-profile-view-zip-code" class="fw-bold fs-6 text-gray-800">{{ $user->zip_code ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.country') }}</label>
				<div class="col-lg-8">
					<span id="user-profile-view-country" class="fw-bold fs-6 text-gray-800">{{ $user->country ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.contact_1') }}</label>
				<div class="col-lg-8">
					<span id="user-profile-view-contact-1" class="fw-bold fs-6 text-gray-800">{{ $user->contact_1 ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.contact_2') }}</label>
				<div class="col-lg-8">
					<span id="user-profile-view-contact-2" class="fw-bold fs-6 text-gray-800">{{ $user->contact_2 ?? '—' }}</span>
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.fields.website') }}</label>
				<div class="col-lg-8" id="user-profile-view-website">
					@if($user->website)
						<a href="{{ \Illuminate\Support\Str::startsWith($user->website, 'http') ? $user->website : 'https://' . $user->website }}" target="_blank" rel="noopener" class="fw-bold fs-6 text-gray-800 text-hover-primary">{{ $user->website }}</a>
					@else
						<span class="fw-bold fs-6 text-gray-800">—</span>
					@endif
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.email_verified_label') }}</label>
				<div class="col-lg-8">
					@if($user->email_verified_at)
						<span class="fw-bold fs-6 text-gray-800">{{ $user->email_verified_at->format('d.m.Y. H:i') }}</span>
					@else
						<span class="fw-bold fs-6 text-gray-600">{{ __('userprofile::userprofile.email_verification.status_not_verified') }}</span>
					@endif
				</div>
			</div>
			<div class="row mb-7">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.last_updated') }}</label>
				<div class="col-lg-8">
					<span class="fw-bold fs-6 text-gray-800">{{ $user->updated_at->format('d.m.Y. H:i') }}</span>
				</div>
			</div>
			<div class="row mb-10">
				<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.profile.created_at') }}</label>
				<div class="col-lg-8">
					<span class="fw-bold fs-6 text-gray-800">{{ $user->created_at->format('d.m.Y. H:i') }}</span>
				</div>
			</div>
		</div>
	</div>
	<!--end::Profile Details-->
		</div>
		<!--end::Tab Pregled-->
		<!--begin::Tab Podešavanja-->
		<div class="tab-pane fade" id="tab-podesavanja" role="tabpanel">
			<div class="card mb-5 mb-xl-10">
				<div class="card-header">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.settings.title') }}</h3>
				</div>
				<div class="card-body p-9">
					@php
						$adminLanguageLabels = [
							'en' => ['name' => 'English', 'flag' => 'united-states.svg'],
							'sr' => ['name' => 'Srpski', 'flag' => 'serbia.svg'],
						];
					@endphp
					<div class="row mb-7">
						<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.settings.admin_language') }}</label>
						<div class="col-lg-8">
							@if(!empty($viewUserMode))
								<span class="text-gray-800 fw-semibold">{{ $adminLanguageLabels[$currentAdminLanguage]['name'] ?? $currentAdminLanguage }}</span>
							@else
								<div class="d-flex flex-wrap gap-2">
									@foreach($adminEnabledLanguages as $lang)
										@if(isset($adminLanguageLabels[$lang]))
											<a href="{{ route('admin.language.switch', $lang) }}" class="btn btn-sm {{ $currentAdminLanguage === $lang ? 'btn-primary' : 'btn-light-primary' }}">
												<img class="w-15px h-15px rounded-1 me-2" src="{{ asset('admin-default/assets/media/flags/' . $adminLanguageLabels[$lang]['flag']) }}" alt="">
												{{ $adminLanguageLabels[$lang]['name'] }}
											</a>
										@endif
									@endforeach
								</div>
								<div class="form-text text-muted mt-2">{{ __('userprofile::userprofile.settings.admin_language_hint') }}</div>
							@endif
						</div>
					</div>
					<div class="row mb-7">
						<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.settings.theme') }}</label>
						<div class="col-lg-8">
							@if(!empty($viewUserMode))
								<span id="view-only-theme-display" class="text-gray-800 fw-semibold" data-theme-light="{{ __('userprofile::userprofile.settings.theme_light') }}" data-theme-dark="{{ __('userprofile::userprofile.settings.theme_dark') }}">—</span>
								<script>
									(function(){var t=document.documentElement.getAttribute('data-bs-theme')||localStorage.getItem('data-bs-theme')||'light';var s=document.getElementById('view-only-theme-display');if(s)s.textContent=s.getAttribute(t==='dark'?'data-theme-dark':'data-theme-light')||'—';})();
								</script>
							@else
								<div class="d-flex flex-wrap gap-2" id="profile-theme-buttons">
									<button type="button" class="btn btn-sm btn-light-primary profile-theme-btn" data-theme="light">
										<i class="ki-duotone ki-night-day fs-4 me-2"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span><span class="path6"></span><span class="path7"></span><span class="path8"></span><span class="path9"></span><span class="path10"></span></i>
										{{ __('userprofile::userprofile.settings.theme_light') }}
									</button>
									<button type="button" class="btn btn-sm btn-light-primary profile-theme-btn" data-theme="dark">
										<i class="ki-duotone ki-moon fs-4 me-2"><span class="path1"></span><span class="path2"></span></i>
										{{ __('userprofile::userprofile.settings.theme_dark') }}
									</button>
								</div>
								<div class="form-text text-muted mt-2">{{ __('userprofile::userprofile.settings.theme_hint') }}</div>
							@endif
						</div>
					</div>
					<!--begin::Email notifikacije + Privatnost i prikaz (jedna forma)-->
					<form action="{{ route('admin.user-profile.settings.update') }}" method="POST" id="form-podesavanja">
						@csrf
						@if(!empty($editingOtherUser) && !empty($viewUserId))
							<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />
						@endif
						<div class="separator separator-dashed my-7"></div>
						<h5 class="fw-bold mb-4">{{ __('userprofile::userprofile.settings.email_notifications') }}</h5>
						<p class="text-muted fs-6 mb-5">{{ __('userprofile::userprofile.settings.email_notifications_hint') }}</p>
						<div class="row mb-5">
							<div class="col-lg-8">
								<label class="form-check form-check-custom form-check-solid mb-4">
									<input class="form-check-input" type="checkbox" name="notify_on_login" value="1" {{ $user->notify_on_login ? 'checked' : '' }} />
									<span class="form-check-label fw-semibold text-gray-700">{{ __('userprofile::userprofile.settings.notify_login') }}</span>
								</label>
								<label class="form-check form-check-custom form-check-solid mb-4">
									<input class="form-check-input" type="checkbox" name="notify_on_failed_login" value="1" {{ $user->notify_on_failed_login ? 'checked' : '' }} />
									<span class="form-check-label fw-semibold text-gray-700">{{ __('userprofile::userprofile.settings.notify_failed_login') }}</span>
								</label>
								<label class="form-check form-check-custom form-check-solid mb-4">
									<input class="form-check-input" type="checkbox" name="notify_on_password_change" value="1" {{ $user->notify_on_password_change ? 'checked' : '' }} />
									<span class="form-check-label fw-semibold text-gray-700">{{ __('userprofile::userprofile.settings.notify_password_change') }}</span>
								</label>
							</div>
						</div>
						<!--begin::Privatnost i prikaz-->
						<div class="separator separator-dashed my-7"></div>
						<h5 class="fw-bold mb-4">{{ __('userprofile::userprofile.settings.privacy_display') }}</h5>
						<div class="row mb-5">
							<label class="col-lg-4 fw-semibold text-muted">{{ __('userprofile::userprofile.settings.visibility_name_label') }}</label>
							<div class="col-lg-8">
								<select name="visibility_name" class="form-select form-select-solid">
									<option value="public" {{ ($user->visibility_name ?? 'public') === 'public' ? 'selected' : '' }}>{{ __('userprofile::userprofile.settings.visibility_public') }}</option>
									<option value="logged_in" {{ ($user->visibility_name ?? '') === 'logged_in' ? 'selected' : '' }}>{{ __('userprofile::userprofile.settings.visibility_logged_in') }}</option>
									<option value="nobody" {{ ($user->visibility_name ?? '') === 'nobody' ? 'selected' : '' }}>{{ __('userprofile::userprofile.settings.visibility_nobody') }}</option>
								</select>
								<div class="form-text text-muted mt-1">{{ __('userprofile::userprofile.settings.visibility_name_hint') }}</div>
							</div>
						</div>
						<div class="row mb-5">
							<div class="col-lg-8 offset-lg-4">
								<label class="form-check form-check-custom form-check-solid mb-4">
									<input class="form-check-input" type="checkbox" name="hide_email" value="1" {{ $user->hide_email ? 'checked' : '' }} />
									<span class="form-check-label fw-semibold text-gray-700">{{ __('userprofile::userprofile.settings.hide_email') }}</span>
								</label>
								<label class="form-check form-check-custom form-check-solid mb-4">
									<input class="form-check-input" type="checkbox" name="analytics_cookies_consent" value="1" {{ $user->analytics_cookies_consent ? 'checked' : '' }} />
									<span class="form-check-label fw-semibold text-gray-700">{{ __('userprofile::userprofile.settings.analytics_consent') }}</span>
								</label>
							</div>
						</div>
						<div class="separator separator-dashed my-7"></div>
						<button type="submit" class="btn btn-primary" data-loading-text="{{ __('userprofile::userprofile.settings.saving') }}">{{ __('userprofile::userprofile.settings.save_changes') }}</button>
					</form>
					<!--end::Email notifikacije + Privatnost i prikaz-->
				</div>
			</div>
		</div>
		<!--end::Tab Podešavanja-->
		<!--begin::Tab Aktivnost-->
		<div class="tab-pane fade" id="tab-aktivnost" role="tabpanel">
			<div class="card mb-5 mb-xl-10">
				<div class="card-header border-0 pt-6 d-flex flex-wrap align-items-center flex-stack gap-2">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.activity_filter.my_activity') }}</h3>
					<div class="card-toolbar d-flex align-items-center flex-wrap gap-2">
						<span class="text-muted fs-7 me-2">{{ __('userprofile::userprofile.activity_filter.filter_by') }}:</span>
						<div class="btn-group btn-group-sm" role="group">
							<button type="button" class="btn btn-sm activity-filter-btn {{ $activityFilter === 'all' ? 'btn-primary' : 'btn-light-primary' }}" data-activity-filter="all">{{ __('userprofile::userprofile.activity_filter.all') }}</button>
							<button type="button" class="btn btn-sm activity-filter-btn {{ $activityFilter === 'security' ? 'btn-primary' : 'btn-light-primary' }}" data-activity-filter="security">{{ __('userprofile::userprofile.activity_filter.security') }}</button>
							<button type="button" class="btn btn-sm activity-filter-btn {{ $activityFilter === 'profile' ? 'btn-primary' : 'btn-light-primary' }}" data-activity-filter="profile">{{ __('userprofile::userprofile.activity_filter.profile') }}</button>
							<button type="button" class="btn btn-sm activity-filter-btn {{ $activityFilter === 'system' ? 'btn-primary' : 'btn-light-primary' }}" data-activity-filter="system">{{ __('userprofile::userprofile.activity_filter.system') }}</button>
						</div>
						<span class="bullet bullet-vertical h-25px bg-gray-300 me-2"></span>
						<label class="d-flex align-items-center gap-1 text-muted fs-8 mb-0">
							<span>{{ __('userprofile::userprofile.activity_filter.date_from') }}</span>
							<input type="date" class="form-control form-control-sm form-control-solid w-150px" id="activity-date-from" max="{{ date('Y-m-d') }}" />
						</label>
						<label class="d-flex align-items-center gap-1 text-muted fs-8 mb-0">
							<span>{{ __('userprofile::userprofile.activity_filter.date_to') }}</span>
							<input type="date" class="form-control form-control-sm form-control-solid w-150px" id="activity-date-to" max="{{ date('Y-m-d') }}" />
						</label>
						<button type="button" class="btn btn-sm btn-light" id="activity-filter-reset">{{ __('userprofile::userprofile.activity_filter.reset') }}</button>
					</div>
				</div>
				<div class="card-body" id="activity-timeline-container">
					@include('userprofile::partials.activity-timeline', ['activitiesGroupedByDay' => $activitiesGroupedByDay, 'profileUser' => $user])
				</div>
			</div>
		</div>
		<!--end::Tab Aktivnost-->
		<!--begin::Tab Bezbednost-->
		<div class="tab-pane fade" id="tab-bezbednost" role="tabpanel">
			<!--begin::Aktivne sesije / uređaji-->
			<div class="card mb-5 mb-xl-10">
				<div class="card-header flex-wrap">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.sessions.title') }}</h3>
					@if($userSessions->count() > 0)
						<div class="card-toolbar">
							<form action="{{ route('admin.user-profile.sessions.revoke-all') }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('userprofile::userprofile.sessions.revoke_all_confirm') }}');">
								@csrf
								@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
								<button type="submit" class="btn btn-sm btn-light-danger">{{ __('userprofile::userprofile.sessions.revoke_all') }}</button>
							</form>
						</div>
					@endif
				</div>
				<div class="card-body p-5 p-lg-9">
					@if($userSessions->count() > 0)
						<div class="table-responsive">
							<table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-4">
								<thead>
									<tr class="fw-bold text-muted">
										<th class="min-w-50px text-center">{{ __('userprofile::userprofile.sessions.no') }}</th>
										<th class="min-w-120px">{{ __('userprofile::userprofile.sessions.device') }}</th>
										<th class="min-w-100px">{{ __('userprofile::userprofile.sessions.location') }}</th>
										<th class="min-w-80px">{{ __('userprofile::userprofile.sessions.ip_address') }}</th>
										<th class="min-w-120px">{{ __('userprofile::userprofile.sessions.last_activity') }}</th>
										<th class="min-w-80px">{{ __('userprofile::userprofile.sessions.status') }}</th>
										<th class="text-end min-w-100px">{{ __('userprofile::userprofile.sessions.revoke_device') }}</th>
									</tr>
								</thead>
								<tbody>
									@foreach($userSessions as $us)
										<tr data-session-id="{{ $us->id }}">
											<td class="text-center text-muted">{{ $loop->iteration }}</td>
											<td>
												<span class="text-gray-800 fw-semibold d-block">{{ $us->device_info ?? '—' }}</span>
											</td>
											<td>
												@if($us->location_city || $us->location_country)
													{{ trim(($us->location_city ?? '') . ', ' . ($us->location_country ?? ''), ', ') }}
												@else
													<span class="text-muted">{{ __('userprofile::userprofile.sessions.location_unknown') }}</span>
												@endif
											</td>
											<td><span class="text-muted fs-7">{{ $sessionService->maskIp($us->ip_address) }}</span></td>
											<td><span class="text-muted fs-7">{{ $us->last_activity ? $us->last_activity->format('d.m.Y H:i') : '—' }}</span></td>
											<td>
												@if($us->isCurrentSession($currentSessionId))
													<span class="badge badge-light-success">{{ __('userprofile::userprofile.sessions.this_session') }}</span>
												@endif
											</td>
											<td class="text-end">
												@if(!$us->isCurrentSession($currentSessionId))
													<form action="{{ route('admin.user-profile.sessions.revoke', $us->id) }}" method="POST" class="d-inline security-ajax-form" data-confirm="{{ __('userprofile::userprofile.sessions.revoke_device_confirm') }}">
														@csrf
														@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
														@method('DELETE')
														<button type="submit" class="btn btn-sm btn-light-danger">{{ __('userprofile::userprofile.sessions.revoke_device') }}</button>
													</form>
												@else
													<span class="text-muted fs-8">{{ __('userprofile::userprofile.sessions.current_session_label') }}</span>
												@endif
											</td>
										</tr>
									@endforeach
								</tbody>
							</table>
						</div>
					@else
						<div class="p-9 text-center text-muted">{{ __('userprofile::userprofile.sessions.empty') }}</div>
					@endif
				</div>
			</div>
			<!--end::Aktivne sesije / uređaji-->
			<div class="card mb-5 mb-xl-10">
				<div class="card-header">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.security.title') }}</h3>
				</div>
				<div class="card-body p-9">
					<form action="{{ route('admin.user-profile.password.update') }}" method="POST" id="form-password-change" class="security-ajax-form">
						@csrf
						@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
						@if(empty($editingOtherUser))
						<div class="row mb-5">
							<label class="col-lg-4 col-form-label required fw-semibold">{{ __('userprofile::userprofile.security.current_password') }}</label>
							<div class="col-lg-8">
								<input type="password" name="current_password" class="form-control form-control-solid" required autocomplete="current-password" />
								@error('current_password')
									<div class="text-danger fs-7 mt-1">{{ $message }}</div>
								@enderror
							</div>
						</div>
						@endif
						<div class="row mb-5">
							<label class="col-lg-4 col-form-label required fw-semibold">{{ __('userprofile::userprofile.security.new_password') }}</label>
							<div class="col-lg-8">
								<input type="password" name="password" id="password-new" class="form-control form-control-solid" required autocomplete="new-password" minlength="8" />
								<div class="d-flex align-items-center gap-2 mt-2" id="password-strength-wrap">
									<span class="text-muted fs-7">{{ __('userprofile::userprofile.security.strength') }}:</span>
									<div class="flex-grow-1 rounded overflow-hidden bg-light" style="min-width: 80px; height: 6px;">
										<div id="password-strength-bar" role="progressbar" style="width: 0%; height: 100%; min-width: 0; background-color: #e4e6ef; transition: width 0.2s ease, background-color 0.2s ease;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
									</div>
									<span id="password-strength-text" class="fs-7 fw-semibold text-muted" style="min-width: 4ch;">—</span>
								</div>
								@error('password')
									<div class="text-danger fs-7 mt-1">{{ $message }}</div>
								@enderror
							</div>
						</div>
						<div class="row mb-5">
							<label class="col-lg-4 col-form-label required fw-semibold">{{ __('userprofile::userprofile.security.confirm_password') }}</label>
							<div class="col-lg-8">
								<input type="password" name="password_confirmation" class="form-control form-control-solid" required autocomplete="new-password" minlength="8" />
							</div>
						</div>
						<div class="row mb-5">
							<div class="col-lg-8 offset-lg-4">
								<label class="form-check form-check-custom form-check-solid">
									<input class="form-check-input" type="checkbox" name="logout_other_sessions" value="1" />
									<span class="form-check-label fw-semibold text-gray-700">{{ __('userprofile::userprofile.security.logout_other_sessions') }}</span>
								</label>
							</div>
						</div>
						<button type="submit" class="btn btn-primary" data-loading-text="{{ __('userprofile::userprofile.security.saving') }}">{{ __('userprofile::userprofile.security.submit') }}</button>
					</form>
				</div>
			</div>
			<!--begin::Email verifikacija-->
			<div class="card mb-5 mb-xl-10">
				<div class="card-header">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.email_verification.title') }}</h3>
					<div class="card-toolbar">
						@if($user->hasVerifiedEmail())
							<span class="badge badge-light-success fs-7">{{ __('userprofile::userprofile.email_verification.status_verified') }}</span>
						@else
							<span class="badge badge-light-warning fs-7">{{ __('userprofile::userprofile.email_verification.status_not_verified') }}</span>
						@endif
					</div>
				</div>
				<div class="card-body p-5 p-lg-9">
					@if($user->hasVerifiedEmail())
						<p class="text-gray-700 mb-0">
							<span class="text-success me-2">✔</span>
							{{ __('userprofile::userprofile.email_verification.status_verified') }}
						</p>
						<p class="text-muted fs-7 mt-2 mb-0">
							{{ __('userprofile::userprofile.email_verification.verified_at') }}: {{ $user->email_verified_at->format('d.m.Y H:i') }}
						</p>
					@else
						<p class="text-muted mb-3">{{ __('userprofile::userprofile.email_verification.status_not_verified') }}</p>
						@if(session('status') === 'verification-link-sent')
							<div class="alert alert-success py-3 mb-3">{{ __('userprofile::userprofile.email_verification.sent') }}</div>
						@endif
						@if(session('error'))
							<div class="alert alert-warning py-3 mb-3">{{ session('error') }}</div>
						@endif
						<form action="{{ route('admin.user-profile.email-verification.resend') }}" method="POST" class="security-ajax-form">
							@csrf
							@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
							<button type="submit" class="btn btn-primary">{{ __('userprofile::userprofile.email_verification.resend') }}</button>
						</form>
					@endif
				</div>
			</div>
			<!--end::Email verifikacija-->
			<!--begin::Dvofaktorska autentifikacija (2FA) - Email OTP-->
			<div class="card mb-5 mb-xl-10">
				<div class="card-header">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.two_factor.title') }}</h3>
					<div class="card-toolbar">
						@if($user->hasTwoFactorEnabled())
							<span class="badge badge-light-success fs-7">{{ __('userprofile::userprofile.two_factor.status_enabled') }}</span>
						@else
							<span class="badge badge-light-secondary fs-7">{{ __('userprofile::userprofile.two_factor.not_available') }}</span>
						@endif
					</div>
				</div>
				<div class="card-body p-5 p-lg-9">
					<p class="text-muted fs-7 mb-4">{{ __('userprofile::userprofile.two_factor.otp_hint') }}</p>
					@if($user->hasTwoFactorEnabled())
						<form action="{{ route('admin.user-profile.two-factor.disable') }}" method="POST" class="security-ajax-form" data-confirm="{{ __('userprofile::userprofile.two_factor.disable_confirm') }}">
							@csrf
							@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
							<div class="d-flex flex-wrap align-items-center gap-2">
								<input type="password" name="current_password" class="form-control form-control-solid w-auto" style="min-width: 200px;" placeholder="{{ __('userprofile::userprofile.security.current_password') }}" required />
								<button type="submit" class="btn btn-light-danger">{{ __('userprofile::userprofile.two_factor.disable') }}</button>
							</div>
						</form>
					@else
						<form action="{{ route('admin.user-profile.two-factor.enable') }}" method="POST" class="security-ajax-form" data-confirm="{{ __('userprofile::userprofile.two_factor.enable_confirm') }}">
							@csrf
							@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
							<div class="d-flex flex-wrap align-items-center gap-2">
								<input type="password" name="current_password" class="form-control form-control-solid w-auto" style="min-width: 200px;" placeholder="{{ __('userprofile::userprofile.security.current_password') }}" required />
								<button type="submit" class="btn btn-success">{{ __('userprofile::userprofile.two_factor.enable') }}</button>
							</div>
						</form>
					@endif
				</div>
			</div>
			<!--end::Dvofaktorska autentifikacija (2FA)-->
			<!--begin::Recovery / sigurnosne opcije (napredno)-->
			<div class="card mb-5 mb-xl-10">
				<div class="card-header">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.recovery.title') }}</h3>
					<div class="card-toolbar">
						<span class="badge badge-light-info fs-8">{{ __('userprofile::userprofile.recovery.advanced') }}</span>
					</div>
				</div>
				<div class="card-body p-5 p-lg-9">
					@if(session('status') === 'password-reset-link-sent')
						<div class="alert alert-success py-3 mb-4">{{ __('userprofile::userprofile.recovery.reset_link_sent') }}</div>
					@endif
					@if(session('recovery_error'))
						<div class="alert alert-warning py-3 mb-4">{{ session('recovery_error') }}</div>
					@endif
					<p class="text-muted fs-7 mb-5">{{ __('userprofile::userprofile.recovery.subtitle') }}</p>

					<!-- Reset lozinke (link) -->
					<div class="d-flex flex-wrap align-items-center gap-2 mb-5 pb-5 border-bottom border-gray-200">
						<div class="flex-grow-1">
							<div class="fw-semibold text-gray-800 mb-1">{{ __('userprofile::userprofile.recovery.reset_password_link') }}</div>
							<p class="text-muted fs-7 mb-0">{{ __('userprofile::userprofile.recovery.reset_password_hint') }}</p>
						</div>
						<form action="{{ route('admin.user-profile.recovery.send-password-reset') }}" method="POST" class="d-inline security-ajax-form">
							@csrf
							@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
							<button type="submit" class="btn btn-sm btn-light-primary">{{ __('userprofile::userprofile.recovery.send_reset_link') }}</button>
						</form>
					</div>

					<!-- Backup email -->
					<div class="d-flex flex-wrap align-items-start gap-2">
						<div class="flex-grow-1 min-w-200px">
							<div class="fw-semibold text-gray-800 mb-1">{{ __('userprofile::userprofile.recovery.backup_email') }}</div>
							<p class="text-muted fs-7 mb-2">{{ __('userprofile::userprofile.recovery.backup_email_hint') }}</p>
							<form action="{{ route('admin.user-profile.recovery.backup-email.update') }}" method="POST" class="security-ajax-form d-flex flex-wrap align-items-center gap-2">
								@csrf
								@if(!empty($editingOtherUser) && !empty($viewUserId))<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />@endif
								<input type="email" name="backup_email" class="form-control form-control-solid form-control-sm w-100 w-sm-auto" style="min-width: 220px;" placeholder="{{ __('userprofile::userprofile.recovery.backup_email_placeholder') }}" value="{{ old('backup_email', $user->backup_email) }}" />
								<button type="submit" class="btn btn-sm btn-light-primary">{{ __('userprofile::userprofile.recovery.save_backup_email') }}</button>
							</form>
						</div>
					</div>
				</div>
			</div>
			<!--end::Recovery / sigurnosne opcije-->
			<!--begin::Poslednje bezbednosne aktivnosti-->
			<div class="card mb-5 mb-xl-10">
				<div class="card-header border-0 pt-6 d-flex flex-wrap align-items-center flex-stack gap-2">
					<h3 class="card-title fw-bold m-0">{{ __('userprofile::userprofile.security_activities.title') }}</h3>
					<div class="card-toolbar d-flex align-items-center flex-nowrap gap-1">
						<label class="d-flex align-items-center gap-1 text-muted fs-8 mb-0">
							<span class="text-nowrap">{{ __('userprofile::userprofile.activity_filter.date_from') }}</span>
							<input type="date" class="form-control form-control-sm form-control-solid" style="width: 115px;" id="security-activity-date-from" max="{{ date('Y-m-d') }}" />
						</label>
						<label class="d-flex align-items-center gap-1 text-muted fs-8 mb-0">
							<span class="text-nowrap">{{ __('userprofile::userprofile.activity_filter.date_to') }}</span>
							<input type="date" class="form-control form-control-sm form-control-solid" style="width: 115px;" id="security-activity-date-to" max="{{ date('Y-m-d') }}" />
						</label>
						<select class="form-select form-select-sm form-select-solid" style="width: 140px; max-width: 140px;" id="security-activity-event-type" title="{{ __('userprofile::userprofile.security_activities.filter') }}">
							<option value="">{{ __('userprofile::userprofile.security_activities.event_type_all') }}</option>
							<option value="logged in">{{ __('userprofile::userprofile.security_activities.login_success') }}</option>
							<option value="failed login attempt">{{ __('userprofile::userprofile.security_activities.login_failed') }}</option>
							<option value="changed password">{{ __('userprofile::userprofile.security_activities.password_changed') }}</option>
							<option value="failed password change">{{ __('userprofile::userprofile.security_activities.password_change_failed') }}</option>
							<option value="enabled two factor authentication">{{ __('userprofile::userprofile.security_activities.two_factor_enabled') }}</option>
							<option value="disabled two factor authentication">{{ __('userprofile::userprofile.security_activities.two_factor_disabled') }}</option>
							<option value="revoked session">{{ __('userprofile::userprofile.security_activities.revoked_session') }}</option>
							<option value="revoked all sessions">{{ __('userprofile::userprofile.security_activities.revoked_all_sessions') }}</option>
							<option value="requested email verification resend">{{ __('userprofile::userprofile.security_activities.email_verification_sent') }}</option>
							<option value="email verified">{{ __('userprofile::userprofile.security_activities.email_verified') }}</option>
							<option value="requested password reset link">{{ __('userprofile::userprofile.security_activities.password_reset_link_requested') }}</option>
						</select>
						<button type="button" class="btn btn-sm btn-light-primary py-2" id="security-activity-apply">{{ __('userprofile::userprofile.activity_filter.filter_by') }}</button>
						<button type="button" class="btn btn-sm btn-light py-2" id="security-activity-reset">{{ __('userprofile::userprofile.activity_filter.reset') }}</button>
					</div>
				</div>
				<div class="card-body p-5 p-lg-9">
					<div id="security-activities-container">
						@include('userprofile::partials.security-activities-table', [
							'securityActivities' => $securityActivityPaginator->getCollection(),
							'sessionService' => $sessionService,
							'paginator' => $securityActivityPaginator,
							'profileUser' => $user,
						])
					</div>
				</div>
			</div>
			<!--end::Poslednje bezbednosne aktivnosti-->
		</div>
		<!--end::Tab Bezbednost-->
	</div>
	<!--end::Tab content-->
</div>

<!--begin::Modal - Edit Profile (template: settings.html)-->
<div class="modal fade" id="kt_modal_edit_profile" tabindex="-1" aria-labelledby="kt_modal_edit_profile_label" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="true">
	<div class="modal-dialog modal-dialog-centered modal-lg">
		<div class="modal-content">
			<div class="modal-header">
				<h2 class="fw-bold" id="kt_modal_edit_profile_label">{{ __('userprofile::userprofile.profile.edit_profile') }}</h2>
				<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
			</div>
			<form action="{{ route('admin.user-profile.profile-details.update') }}" method="POST" id="kt_modal_edit_profile_form" enctype="multipart/form-data">
				@csrf
				@if(!empty($editingOtherUser) && !empty($viewUserId))
					<input type="hidden" name="view_user_id" value="{{ $viewUserId }}" />
				@endif
				<div class="modal-body py-5">
					<div id="kt_modal_edit_profile_errors" class="alert alert-danger d-none mb-5" role="alert"></div>
					@if($errors->any())
						<div class="alert alert-danger d-flex align-items-center mb-5">
							<i class="ki-duotone ki-information-5 fs-2hx text-danger me-3"><span class="path1"></span><span class="path2"></span></i>
							<div class="d-flex flex-column">
								<span class="fw-bold">{{ __('userprofile::userprofile.profile.fix_errors') }}</span>
								<ul class="mb-0 mt-1 ps-3">
									@foreach($errors->all() as $err)
										<li>{{ $err }}</li>
									@endforeach
								</ul>
							</div>
						</div>
					@endif
					<!--begin::Tabs-->
					<ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x mb-5 fs-6" role="tablist">
						<li class="nav-item" role="presentation">
							<a class="nav-link active" data-bs-toggle="tab" href="#kt_modal_edit_profile_tab_profil" role="tab">{{ __('userprofile::userprofile.profile.tab_profile') }}</a>
						</li>
						<li class="nav-item" role="presentation">
							<a class="nav-link" data-bs-toggle="tab" href="#kt_modal_edit_profile_tab_adresa" role="tab">{{ __('userprofile::userprofile.profile.tab_address_contact') }}</a>
						</li>
					</ul>
					<div class="tab-content" id="kt_modal_edit_profile_tab_content">
						<!--begin::Tab Profil-->
						<div class="tab-pane fade show active" id="kt_modal_edit_profile_tab_profil" role="tabpanel">
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.avatar') }}</label>
								<div class="col-lg-8">
									<div class="image-input image-input-outline" data-kt-image-input="true" style="background-image: url('{{ asset('admin-default/assets/media/svg/avatars/blank.svg') }}')">
										<div class="image-input-wrapper w-125px h-125px {{ $user->avatar ? '' : 'd-flex align-items-center justify-content-center bg-light-primary' }}" style="{{ $user->avatar ? "background-image: url('" . asset($user->avatar) . "')" : '' }}">
														@if(!$user->avatar)
															<span class="text-primary fs-2hx fw-bold">{{ $user->initials }}</span>
														@endif
													</div>
										<label class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="change" data-bs-toggle="tooltip" title="{{ __('userprofile::userprofile.profile.change_avatar') }}">
											<i class="ki-duotone ki-pencil fs-7"><span class="path1"></span><span class="path2"></span></i>
											<input type="file" name="avatar" accept=".png, .jpg, .jpeg" />
											<input type="hidden" name="avatar_remove" />
										</label>
										<span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="cancel" data-bs-toggle="tooltip" title="{{ __('userprofile::userprofile.profile.cancel_avatar') }}"><i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i></span>
										<span class="btn btn-icon btn-circle btn-active-color-primary w-25px h-25px bg-body shadow" data-kt-image-input-action="remove" data-bs-toggle="tooltip" title="{{ __('userprofile::userprofile.profile.remove_avatar') }}"><i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i></span>
									</div>
									<div class="form-text">{{ __('userprofile::userprofile.profile.avatar_formats') }}</div>
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label required fw-semibold fs-6">{{ __('userprofile::userprofile.profile.full_name_label') }}</label>
								<div class="col-lg-8">
									<div class="row">
										<div class="col-lg-6 fv-row">
											<input type="text" name="first_name" class="form-control form-control-lg form-control-solid mb-3 mb-lg-0" placeholder="{{ __('userprofile::userprofile.profile.fields.first_name') }}" value="{{ old('first_name', $user->first_name) }}" />
										</div>
										<div class="col-lg-6 fv-row">
											<input type="text" name="last_name" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.last_name') }}" value="{{ old('last_name', $user->last_name) }}" />
										</div>
									</div>
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label required fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.email') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="email" name="email" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.email') }}" value="{{ old('email', $user->email) }}" required />
								</div>
							</div>
							@if(!empty($editingOtherUser) && !empty($assignableRoles))
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('usermanager::usermanager.role') }}</label>
								<div class="col-lg-8 fv-row">
									<select name="role" class="form-select form-select-solid form-select-lg">
										<option value="">{{ __('usermanager::usermanager.select_role') }}</option>
										@foreach($assignableRoles as $roleName => $roleValue)
											<option value="{{ $roleName }}" {{ $user->roles->first()?->name === $roleName ? 'selected' : '' }}>{{ $roleName }}</option>
										@endforeach
									</select>
								</div>
							</div>
							@endif
						</div>
						<!--end::Tab Profil-->
						<!--begin::Tab Adresa i kontakt-->
						<div class="tab-pane fade" id="kt_modal_edit_profile_tab_adresa" role="tabpanel">
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.address') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="text" name="address" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.address') }}" value="{{ old('address', $user->address) }}" />
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.city') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="text" name="city" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.city') }}" value="{{ old('city', $user->city) }}" />
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.zip_code') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="text" name="zip_code" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.zip_code') }}" value="{{ old('zip_code', $user->zip_code) }}" />
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.country') }}</label>
								<div class="col-lg-8 fv-row">
									<select name="country" class="form-select form-select-lg form-select-solid @error('country') is-invalid @enderror" data-control="select2" data-placeholder="{{ __('userprofile::userprofile.profile.fields.select_country') }}" data-allow-clear="true">
										<option value=""></option>
										@foreach ($countries ?? [] as $c)
										<option value="{{ $c->code }}" @selected(old('country', $user->country) == $c->code || old('country', $user->country) == $c->name)>{{ $c->name }} ({{ $c->code }})</option>
										@endforeach
									</select>
									@error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.contact_1') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="text" name="contact_1" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.contact_1') }}" value="{{ old('contact_1', $user->contact_1) }}" />
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.contact_2') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="text" name="contact_2" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.contact_2') }}" value="{{ old('contact_2', $user->contact_2) }}" />
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.website') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="text" name="website" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.website') }}" value="{{ old('website', $user->website) }}" />
								</div>
							</div>
							<div class="row mb-6">
								<label class="col-lg-4 col-form-label fw-semibold fs-6">{{ __('userprofile::userprofile.profile.fields.jmbg') }}</label>
								<div class="col-lg-8 fv-row">
									<input type="text" name="jmbg" class="form-control form-control-lg form-control-solid" placeholder="{{ __('userprofile::userprofile.profile.fields.jmbg') }}" maxlength="13" value="{{ old('jmbg', $user->jmbg) }}" />
								</div>
							</div>
						</div>
						<!--end::Tab Adresa i kontakt-->
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('userprofile::userprofile.profile.cancel') }}</button>
					<button type="submit" class="btn btn-primary" data-loading-text="{{ __('userprofile::userprofile.settings.saving') }}">{{ __('userprofile::userprofile.profile.save') }}</button>
				</div>
			</form>
		</div>
	</div>
</div>
<!--end::Modal - Edit Profile-->

@push('scripts')
@if(!empty($viewUserMode))
<script>
(function() {
	var container = document.querySelector('[data-user-profile-view-only="true"]');
	if (!container) return;
	['#tab-podesavanja', '#tab-bezbednost'].forEach(function(sel) {
		var tab = document.querySelector(sel);
		if (tab) {
			tab.querySelectorAll('input, select, textarea, button[type="submit"]').forEach(function(el) {
				el.disabled = true;
			});
		}
	});
})();
</script>
@endif
<script type="application/json" id="user-profile-config">
{!! json_encode([
	'themeUpdateUrl' => route('admin.user-profile.theme.update'),
	'activityDataUrl' => $activityDataUrl ?? route('admin.user-profile.activity.data'),
	'securityActivityDataUrl' => route('admin.user-profile.security-activity.data'),
	'activityLoadError' => __('userprofile::userprofile.activity_filter.load_error'),
	'settingsSavedMessage' => __('userprofile::userprofile.settings.saved'),
	'settingsSavingMessage' => __('userprofile::userprofile.settings.saving'),
	'settingsSaveError' => __('userprofile::userprofile.js.settings_save_error'),
	'securityLoadingText' => __('userprofile::userprofile.js.loading'),
	'errorGeneric' => __('userprofile::userprofile.js.error'),
	'profileSavedMessage' => __('userprofile::userprofile.profile.saved'),
	'confirmAssignPrivilegedRole' => __('userprofile::userprofile.profile.confirm_assign_privileged_role'),
	'csrfToken' => request()->session()->token(),
	'successMessage' => session('success'),
	'openEditProfileModal' => session('open_edit_profile_modal', false),
	'strengthWeak' => __('userprofile::userprofile.security.strength_weak'),
	'strengthMedium' => __('userprofile::userprofile.security.strength_medium'),
	'strengthStrong' => __('userprofile::userprofile.security.strength_strong'),
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}
</script>
<script src="{{ asset('modules/userprofile/js/overview.js') }}"></script>
@endpush
@endsection
