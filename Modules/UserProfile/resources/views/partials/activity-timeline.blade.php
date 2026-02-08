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
					@include('userprofile::partials.activity-description', ['activity' => $activity])
					@if(!empty($profileUser) && $activity->causer && $activity->causer->id !== $profileUser->id)
						<span class="text-muted fw-normal fs-6"> – {{ __('userprofile::userprofile.activity.by_user', ['name' => $activity->causer->full_name ?? $activity->causer->name ?? '—']) }}</span>
					@endif
				</div>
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
