<div class="timeline">
	@forelse($activitiesGroupedByDay as $group)
	<div class="mb-8">
		<div class="fs-5 fw-bold text-gray-700 mb-4">{{ $group['label'] }}</div>
		@foreach($group['activities'] as $activity)
		@php
			$icon = 'ki-abstract-26';
			$iconClass = 'text-gray-500';
			$desc = strtolower($activity->description ?? '');
			if (stripos($desc, 'created') !== false) { $icon = 'ki-pencil'; $iconClass = 'text-success'; }
			elseif (stripos($desc, 'updated') !== false || stripos($desc, 'changed') !== false) { $icon = 'ki-notepad-edit'; $iconClass = 'text-primary'; }
			elseif (stripos($desc, 'deleted') !== false || stripos($desc, 'removed') !== false) { $icon = 'ki-trash'; $iconClass = 'text-danger'; }
			elseif (stripos($desc, 'failed') !== false) { $icon = 'ki-information-5'; $iconClass = 'text-danger'; }
			elseif (stripos($desc, 'login') !== false || stripos($desc, 'logged') !== false) { $icon = 'ki-abstract-26'; $iconClass = 'text-success'; }
			elseif (stripos($desc, 'registered') !== false) { $icon = 'ki-user-tick'; $iconClass = 'text-info'; }
		@endphp
		<div class="timeline-item">
			<div class="timeline-line w-40px"></div>
			<div class="timeline-icon symbol symbol-circle symbol-40px me-4">
				<div class="symbol-label bg-light">
					<i class="ki-duotone {{ $icon }} fs-2 {{ $iconClass }}"><span class="path1"></span><span class="path2"></span></i>
				</div>
			</div>
			<div class="timeline-content mb-10 mt-n1">
				<div class="fs-5 fw-semibold mb-2">
					@if($activity->description === 'changed password')
						{{ __('userprofile::userprofile.activity.changed_password') }}
					@elseif($activity->description === 'failed password change')
						{{ __('userprofile::userprofile.activity.failed_password_change') }}
					@elseif($activity->description === 'revoked session')
						{{ __('userprofile::userprofile.activity.revoked_session') }}
					@elseif($activity->description === 'revoked all sessions')
						{{ __('userprofile::userprofile.activity.revoked_all_sessions') }}
					@elseif($activity->description === 'enabled two factor authentication')
						{{ __('userprofile::userprofile.activity.two_factor_enabled') }}
					@elseif($activity->description === 'disabled two factor authentication')
						{{ __('userprofile::userprofile.activity.two_factor_disabled') }}
					@elseif($activity->description === 'regenerated two factor backup codes')
						{{ __('userprofile::userprofile.activity.two_factor_backup_codes_regenerated') }}
					@elseif($activity->description === 'requested email verification resend')
						{{ __('userprofile::userprofile.activity.email_verification_resend_requested') }}
					@elseif($activity->description === 'email verified')
						{{ __('userprofile::userprofile.activity.email_verified') }}
					@elseif($activity->description === 'updated profile details')
						{{ __('userprofile::userprofile.activity.profile_details_updated') }}
					@elseif($activity->description === 'requested password reset link')
						{{ __('userprofile::userprofile.activity.password_reset_link_requested') }}
					@elseif($activity->description === 'logged in')
						{{ __('userprofile::userprofile.security_activities.login_success') }}
					@elseif($activity->description === 'failed login attempt')
						{{ __('userprofile::userprofile.security_activities.login_failed') }}
					@else
						{{ $activity->description }}
					@endif
				</div>
				@if($activity->description === 'updated notification settings' && !empty($activity->properties['changes']))
					<div class="mt-2 fs-7 text-gray-600">
						@foreach($activity->properties['changes'] as $change)
							<div>{{ $change['label'] }}: {{ $change['from'] ? __('userprofile::userprofile.activity.yes') : __('userprofile::userprofile.activity.no') }} → {{ $change['to'] ? __('userprofile::userprofile.activity.yes') : __('userprofile::userprofile.activity.no') }}</div>
						@endforeach
					</div>
				@elseif(str_starts_with($activity->description ?? '', 'changed theme to') && !empty($activity->properties['theme']))
					<div class="mt-2 fs-7 text-gray-600">{{ __('userprofile::userprofile.settings.theme') }}: {{ $activity->properties['theme'] }}</div>
				@elseif($activity->description === 'updated privacy settings' && !empty($activity->properties['changes']))
					<div class="mt-2 fs-7 text-gray-600">
						@foreach($activity->properties['changes'] as $change)
							<div>{{ $change['label'] }}: {{ $change['from'] }} → {{ $change['to'] }}</div>
						@endforeach
					</div>
				@elseif($activity->description === 'updated profile details' && !empty($activity->properties['changes']))
					<div class="mt-2 fs-7 text-gray-600">
						@foreach($activity->properties['changes'] as $change)
							<div>{{ __($change['label']) }}: {{ $change['from'] ?? '—' }} → {{ $change['to'] ?? '—' }}</div>
						@endforeach
					</div>
				@elseif($activity->description === 'changed password')
					<div class="mt-2 fs-7 text-gray-600">
						{{ __('userprofile::userprofile.activity.logout_other_sessions') }}: {{ !empty($activity->properties['logout_other_sessions']) ? __('userprofile::userprofile.activity.yes') : __('userprofile::userprofile.activity.no') }}
					</div>
				@elseif($activity->description === 'failed password change' && !empty($activity->properties['errors']))
					<div class="mt-2 fs-7 text-gray-600">
						@foreach($activity->properties['errors'] as $field => $messages)
							<div>{{ is_array($messages) ? implode(' ', $messages) : $messages }}</div>
						@endforeach
					</div>
				@elseif($activity->description === 'revoked session' && !empty($activity->properties))
					<div class="mt-2 fs-7 text-gray-600">
						@if(!empty($activity->properties['device_info']))<div>{{ __('userprofile::userprofile.sessions.device') }}: {{ $activity->properties['device_info'] }}</div>@endif
						@if(!empty($activity->properties['ip_address']))<div>{{ __('userprofile::userprofile.sessions.ip_address') }}: {{ $activity->properties['ip_address'] }}</div>@endif
					</div>
				@elseif($activity->description === 'revoked all sessions' && isset($activity->properties['count']))
					<div class="mt-2 fs-7 text-gray-600">{{ $activity->properties['count'] }} {{ __('userprofile::userprofile.sessions.title') }}</div>
				@endif
				<div class="text-muted fs-7">{{ $activity->created_at->format('d.m.Y H:i') }}</div>
				@if($activity->log_name)
					<span class="badge badge-light text-muted mt-2">{{ $activity->log_name }}</span>
				@endif
			</div>
		</div>
		@endforeach
	</div>
	@empty
	<div class="text-center py-10">
		<div class="text-muted fs-6">{{ __('userprofile::userprofile.activity_filter.no_activities') }}</div>
	</div>
	@endforelse
</div>
