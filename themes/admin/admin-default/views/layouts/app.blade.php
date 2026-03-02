<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
	@include('partials.head')
	<!--begin::Body-->
	<body id="kt_body" class="aside-enabled">
		@php
			use Spatie\Activitylog\Models\Activity;
			try {
				$user = auth()->user();
				$activities = $user
					? Activity::with(['causer'])
						->where('causer_id', $user->getKey())
						->where('causer_type', get_class($user))
						->latest()
						->limit(20)
						->get()
					: collect([]);
				$activityLogReadAt = $user?->activity_log_read_at;
				$unread_count = $activityLogReadAt
					? $activities->where('created_at', '>', $activityLogReadAt)->count()
					: $activities->count();
			} catch (\Exception $e) {
				$activities = collect([]);
				$unread_count = 0;
			}
		@endphp
		<!--begin::Theme mode setup on page load-->
		<script>var defaultThemeMode = "light"; var themeMode; if ( document.documentElement ) { if ( document.documentElement.hasAttribute("data-bs-theme-mode")) { themeMode = document.documentElement.getAttribute("data-bs-theme-mode"); } else { if ( localStorage.getItem("data-bs-theme") !== null ) { themeMode = localStorage.getItem("data-bs-theme"); } else { themeMode = defaultThemeMode; } } if (themeMode === "system") { themeMode = window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light"; } document.documentElement.setAttribute("data-bs-theme", themeMode); }</script>
		<!--end::Theme mode setup on page load-->
		<!--begin::Main-->
		<!--begin::Root-->
		<div class="d-flex flex-column flex-root">
			<!--begin::Page-->
			<div class="page d-flex flex-row flex-column-fluid">
				@include('partials.aside')
				<!--begin::Wrapper-->
				<div class="wrapper d-flex flex-column flex-row-fluid" id="kt_wrapper">
					@include('partials.header')
					@if(session()->has('impersonate:original_user_id'))
					<div class="alert alert-warning d-flex align-items-center mb-0 rounded-0 border-0" role="alert">
						<i class="ki-duotone ki-information-5 fs-2x text-warning me-4">
							<span class="path1"></span>
							<span class="path2"></span>
						</i>
						<div class="d-flex flex-column flex-grow-1">
							<span class="fw-bold">{{ __('usermanager::usermanager.impersonating', ['name' => auth()->user()?->full_name ?? auth()->user()?->name ?? '']) }}</span>
							<span class="fs-7">{{ __('usermanager::usermanager.impersonate_leave') }}</span>
						</div>
						<form action="{{ route('admin.users.leave-impersonation') }}" method="POST" class="ms-4">
							@csrf
							<button type="submit" class="btn btn-sm btn-warning">{{ __('usermanager::usermanager.impersonate_leave') }}</button>
						</form>
					</div>
					@endif
					<!--begin::Content-->
					<div class="content d-flex flex-column flex-column-fluid" id="kt_content">
						<!--begin::Post-->
						<div class="post d-flex flex-column-fluid" id="kt_post">
							<!--begin::Container-->
							<div id="kt_content_container" class="container-fluid">
								@include('partials.sitemap-tip')
								<template id="sitemap-tip-template">@include('partials.sitemap-tip-inner')</template>
								@include('partials.session-alerts')
								@yield('content')
							</div>
							<!--end::Container-->
						</div>
						<!--end::Post-->
					</div>
					<!--end::Content-->
					@include('partials.footer')
				</div>
				<!--end::Wrapper-->
			</div>
			<!--end::Page-->
		</div>
		<!--end::Root-->
		<!--begin::Activity Logs Drawer-->
		<div id="kt_activities" class="bg-body drawer drawer-end" data-kt-drawer="true" data-kt-drawer-name="activities" data-kt-drawer-activate="true" data-kt-drawer-overlay="true" data-kt-drawer-width="{default:'300px', 'lg': '900px'}" data-kt-drawer-direction="end" data-kt-drawer-toggle="#kt_activities_toggle" data-kt-drawer-close="#kt_activities_close">
			<div class="card shadow-none border-0 rounded-0">
				<!--begin::Header-->
				<div class="card-header" id="kt_activities_header">
					<h3 class="card-title fw-bold text-dark">Activity Logs</h3>
					<div class="card-toolbar">
						<button type="button" class="btn btn-sm btn-icon btn-active-light-primary me-n5" id="kt_activities_close">
							<i class="ki-duotone ki-cross fs-1">
								<span class="path1"></span>
								<span class="path2"></span>
							</i>
						</button>
					</div>
				</div>
				<!--end::Header-->
				<!--begin::Body-->
				<div class="card-body position-relative" id="kt_activities_body">
					<!--begin::Content-->
					<div id="kt_activities_scroll" class="position-relative scroll-y me-n5 pe-5" data-kt-scroll="true" data-kt-scroll-height="auto" data-kt-scroll-wrappers="#kt_activities_body" data-kt-scroll-dependencies="#kt_activities_header, #kt_activities_footer" data-kt-scroll-offset="5px">
						<!--begin::Timeline items-->
						<div class="timeline">
							@forelse($activities as $activity)
							@php
								// Determine icon based on activity description
								$icon = 'ki-abstract-26';
								$iconClass = 'text-gray-500';
								$desc = strtolower($activity->description);
								if (stripos($desc, 'created') !== false) {
									$icon = 'ki-pencil';
									$iconClass = 'text-success';
								} elseif (stripos($desc, 'updated') !== false || stripos($desc, 'changed') !== false) {
									$icon = 'ki-notepad-edit';
									$iconClass = 'text-primary';
								} elseif (stripos($desc, 'deleted') !== false || stripos($desc, 'removed') !== false) {
									$icon = 'ki-trash';
									$iconClass = 'text-danger';
								} elseif (stripos($desc, 'failed') !== false) {
									$icon = 'ki-information-5';
									$iconClass = 'text-danger';
								} elseif (stripos($desc, 'login') !== false || stripos($desc, 'logged') !== false) {
									$icon = 'ki-abstract-26';
									$iconClass = 'text-success';
								} elseif (stripos($desc, 'registered') !== false) {
									$icon = 'ki-user-tick';
									$iconClass = 'text-info';
								}
							@endphp
							<!--begin::Timeline item-->
							<div class="timeline-item">
								<!--begin::Timeline line-->
								<div class="timeline-line w-40px"></div>
								<!--end::Timeline line-->
								<!--begin::Timeline icon-->
								<div class="timeline-icon symbol symbol-circle symbol-40px me-4">
									<div class="symbol-label bg-light">
										<i class="ki-duotone {{ $icon }} fs-2 {{ $iconClass }}">
											<span class="path1"></span>
											<span class="path2"></span>
										</i>
									</div>
								</div>
								<!--end::Timeline icon-->
								<!--begin::Timeline content-->
								<div class="timeline-content mb-10 mt-n1">
									<!--begin::Timeline heading-->
									<div class="pe-3 mb-5">
										<!--begin::Title-->
										<div class="fs-5 fw-semibold mb-2">{{ $activity->description }}</div>
										<!--end::Title-->
										<!--begin::Description-->
										<div class="d-flex align-items-center mt-1 fs-6">
											<!--begin::Info-->
											<div class="text-muted me-2 fs-7">{{ $activity->created_at->format('M d, Y h:i A') }} by</div>
											<!--end::Info-->
											<!--begin::User-->
											@if($activity->causer)
											<div class="symbol symbol-circle symbol-25px" data-bs-toggle="tooltip" data-bs-boundary="window" data-bs-placement="top" aria-label="{{ $activity->causer->name }}" data-bs-original-title="{{ $activity->causer->name }}">
												@if($activity->causer->avatar)
													<img src="{{ asset($activity->causer->avatar) }}" alt="{{ $activity->causer->name }}">
												@else
													<span class="symbol-label bg-light-primary text-primary fs-8 fw-bold">{{ $activity->causer->initials ?? '?' }}</span>
												@endif
											</div>
											@else
											<div class="symbol symbol-circle symbol-25px" data-bs-toggle="tooltip" data-bs-boundary="window" data-bs-placement="top" aria-label="System" data-bs-original-title="System">
												<div class="symbol-label fs-8 fw-semibold bg-gray-400 text-inverse-primary">S</div>
											</div>
											@endif
											<!--end::User-->
										</div>
										<!--end::Description-->
									</div>
									<!--end::Timeline heading-->
									@if($activity->log_name || $activity->subject_type)
									<!--begin::Timeline details-->
									<div class="overflow-auto pb-5">
										<div class="d-flex align-items-center border border-dashed border-gray-300 rounded min-w-700px px-7 py-3 mb-0">
											@if($activity->log_name)
											<!--begin::Badge-->
											<div class="min-w-175px pe-2">
												<span class="badge badge-light text-muted">{{ $activity->log_name }}</span>
											</div>
											<!--end::Badge-->
											@endif
											@if($activity->subject_type)
											<!--begin::Subject-->
											<div class="min-w-200px pe-2">
												<span class="text-muted fs-7">{{ class_basename($activity->subject_type) }} #{{ $activity->subject_id }}</span>
											</div>
											<!--end::Subject-->
											@endif
										</div>
									</div>
									<!--end::Timeline details-->
									@endif
								</div>
								<!--end::Timeline content-->
							</div>
							<!--end::Timeline item-->
							@empty
							<!--begin::Empty state-->
							<div class="text-center py-10">
								<div class="text-muted fs-6">No activity logs found.</div>
							</div>
							<!--end::Empty state-->
							@endforelse
						</div>
						<!--end::Timeline items-->
					</div>
					<!--end::Content-->
				</div>
				<!--end::Body-->
				<!--begin::Footer-->
				<div class="card-footer py-5 text-center" id="kt_activities_footer">
					<a href="#" class="btn btn-bg-body text-primary">View All Activities
					<i class="ki-duotone ki-arrow-right fs-3 text-primary">
						<span class="path1"></span>
						<span class="path2"></span>
					</i></a>
				</div>
				<!--end::Footer-->
			</div>
    </div>
		<!--end::Activity Logs Drawer-->
		@include('partials.scripts')
		@stack('scripts')
</body>
	<!--end::Body-->
</html>
