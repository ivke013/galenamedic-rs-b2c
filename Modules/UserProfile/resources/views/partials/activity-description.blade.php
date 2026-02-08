{{-- Deljeni partial za formatirani prikaz opisa aktivnosti i properties. Koristi se u UserProfile timeline i UserManager activity. --}}
@php
    $activity = $activity ?? null;
    if (!$activity) return;
@endphp
<span class="text-gray-800 fw-semibold">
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
    @elseif($activity->description === 'updated notification settings')
        {{ __('userprofile::userprofile.activity.notification_settings_updated') }}
    @elseif($activity->description === 'updated privacy settings')
        {{ __('userprofile::userprofile.activity.privacy_settings_updated') }}
    @elseif($activity->description === 'updated role')
        {{ __('userprofile::userprofile.activity.role_updated') }}
    @elseif($activity->description === 'requested password reset link')
        {{ __('userprofile::userprofile.activity.password_reset_link_requested') }}
    @elseif($activity->description === 'logged in')
        {{ __('userprofile::userprofile.security_activities.login_success') }}
    @elseif($activity->description === 'failed login attempt')
        {{ __('userprofile::userprofile.security_activities.login_failed') }}
    @elseif(str_starts_with($activity->description ?? '', 'admin:'))
        {{ $activity->description }}
    @elseif(str_starts_with($activity->description ?? '', 'changed theme to'))
        {{ __('userprofile::userprofile.activity.theme_changed') }}: {{ $activity->properties['theme'] ?? '' }}
    @elseif($activity->description === 'registered')
        {{ __('userprofile::userprofile.activity.registered') }}
    @else
        {{ $activity->description }}
    @endif
</span>
@if($activity->description === 'updated notification settings' && !empty($activity->properties['changes']))
    <div class="mt-2 fs-7 text-gray-600">
        @foreach($activity->properties['changes'] as $key => $change)
            @php $ch = is_array($change) ? $change : (array) $change; @endphp
            <div>{{ $ch['label'] ?? $key }}: {{ ($ch['from'] ?? false) ? __('userprofile::userprofile.activity.yes') : __('userprofile::userprofile.activity.no') }} → {{ ($ch['to'] ?? false) ? __('userprofile::userprofile.activity.yes') : __('userprofile::userprofile.activity.no') }}</div>
        @endforeach
    </div>
@elseif($activity->description === 'updated privacy settings' && !empty($activity->properties['changes']))
    <div class="mt-2 fs-7 text-gray-600">
        @foreach($activity->properties['changes'] as $key => $change)
            @php $ch = is_array($change) ? $change : (array) $change; @endphp
            <div>{{ $ch['label'] ?? $key }}: {{ $ch['from'] ?? '—' }} → {{ $ch['to'] ?? '—' }}</div>
        @endforeach
    </div>
@elseif($activity->description === 'updated profile details' && !empty($activity->properties['changes']))
    <div class="mt-2 fs-7 text-gray-600">
        @foreach($activity->properties['changes'] as $change)
            @php $ch = is_array($change) ? $change : (array) $change; @endphp
            <div>{{ __('userprofile::' . ($ch['label'] ?? '')) }}: {{ $ch['from'] ?? '—' }} → {{ $ch['to'] ?? '—' }}</div>
        @endforeach
    </div>
@elseif($activity->description === 'changed password' && $activity->properties)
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
@elseif(str_starts_with($activity->description ?? '', 'admin:') && !empty($activity->properties))
    <div class="mt-2 fs-7 text-gray-600">
        @if(!empty($activity->properties['target_email']))
            <div>{{ __('usermanager::usermanager.email') }}: {{ $activity->properties['target_email'] }}</div>
        @endif
    </div>
@endif
