@if($securityActivities->count() > 0)
<div class="table-responsive">
	<table class="table table-row-bordered table-row-gray-200 align-middle gs-0 gy-3">
		<thead>
			<tr class="fw-bold text-muted">
				<th class="min-w-180px">{{ __('userprofile::userprofile.security_activities.date_time') }}</th>
				<th class="min-w-120px">{{ __('userprofile::userprofile.security_activities.location_ip') }}</th>
				<th class="min-w-80px text-center">{{ __('userprofile::userprofile.security_activities.status') }}</th>
				<th class="min-w-0">{{ __('userprofile::userprofile.security_activities.event') }}</th>
			</tr>
		</thead>
		<tbody>
			@foreach($securityActivities as $act)
				@php
					$label = match($act->description) {
						'logged in' => __('userprofile::userprofile.security_activities.login_success'),
						'failed login attempt' => __('userprofile::userprofile.security_activities.login_failed'),
						'changed password' => __('userprofile::userprofile.security_activities.password_changed'),
						'failed password change' => __('userprofile::userprofile.security_activities.password_change_failed'),
						'changed email' => __('userprofile::userprofile.security_activities.email_changed'),
						'enabled two factor authentication' => __('userprofile::userprofile.security_activities.two_factor_enabled'),
						'disabled two factor authentication' => __('userprofile::userprofile.security_activities.two_factor_disabled'),
						'regenerated two factor backup codes' => __('userprofile::userprofile.security_activities.two_factor_backup_codes_regenerated'),
						'requested email verification resend' => __('userprofile::userprofile.security_activities.email_verification_sent'),
						'email verified' => __('userprofile::userprofile.security_activities.email_verified'),
						'requested password reset link' => __('userprofile::userprofile.security_activities.password_reset_link_requested'),
						'revoked session' => __('userprofile::userprofile.security_activities.revoked_session'),
						'revoked all sessions' => __('userprofile::userprofile.security_activities.revoked_all_sessions'),
						default => $act->description,
					};
					$isWarning = in_array($act->description, ['failed login attempt', 'failed password change'], true);
					$ip = $act->properties['ip'] ?? null;
				@endphp
				<tr>
					<td><span class="text-gray-800">{{ $act->created_at->format('d.m.Y H:i') }}</span></td>
					<td><span class="text-muted fs-7">{{ $ip ? $sessionService->maskIp($ip) : '—' }}</span></td>
					<td class="text-center">
						@if($isWarning)
							<span class="badge badge-light-warning">{{ __('userprofile::userprofile.security_activities.status_warning') }}</span>
						@else
							<span class="badge badge-light-success">{{ __('userprofile::userprofile.security_activities.status_ok') }}</span>
						@endif
					</td>
					<td><span class="text-gray-700">{{ $label }}@if(!empty($profileUser) && $act->causer && $act->causer->id !== $profileUser->id) <span class="text-muted fs-7">({{ __('userprofile::userprofile.activity.by_user', ['name' => $act->causer->full_name ?? $act->causer->name ?? '—']) }})</span>@endif</span></td>
				</tr>
			@endforeach
		</tbody>
	</table>
</div>
@if($paginator->hasPages())
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-4">
		<div class="text-muted fs-7">
			{{ __('userprofile::userprofile.security_activities.showing') }} {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} {{ __('userprofile::userprofile.security_activities.of') }} {{ $paginator->total() }}
		</div>
		<ul class="pagination pagination-sm mb-0">
			@if($paginator->onFirstPage())
				<li class="page-item disabled"><span class="page-link">‹</span></li>
			@else
				<li class="page-item"><a class="page-link security-activity-page-link" href="#" data-page="{{ $paginator->currentPage() - 1 }}">‹</a></li>
			@endif
			@foreach($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
				<li class="page-item {{ $page == $paginator->currentPage() ? 'active' : '' }}">
					<a class="page-link security-activity-page-link" href="#" data-page="{{ $page }}">{{ $page }}</a>
				</li>
			@endforeach
			@if($paginator->hasMorePages())
				<li class="page-item"><a class="page-link security-activity-page-link" href="#" data-page="{{ $paginator->currentPage() + 1 }}">›</a></li>
			@else
				<li class="page-item disabled"><span class="page-link">›</span></li>
			@endif
		</ul>
	</div>
@endif
@else
	<div class="text-center text-muted py-5">{{ __('userprofile::userprofile.security_activities.empty') }}</div>
@endif
