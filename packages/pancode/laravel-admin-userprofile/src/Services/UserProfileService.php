<?php

namespace PanCode\UserProfile\Services;

use Illuminate\Http\UploadedFile;
use PanCode\UserProfile\Support\UserProfileActivity;

class UserProfileService
{
    public function __construct(
        protected AvatarService $avatarService
    ) {}

    /**
     * Update profile details and log activity. Returns refreshed user.
     *
     * @param object $user User model (update(), getRawOriginal(), fresh())
     * @param array<string, mixed> $data
     */
    public function updateProfileDetails(object $user, array $data, ?UploadedFile $avatarFile, bool $avatarRemove, string $ip): object
    {
        if ($avatarFile) {
            $data['avatar'] = $this->avatarService->update($user, $avatarFile);
        } elseif ($avatarRemove) {
            $this->avatarService->remove($user);
            $data['avatar'] = null;
        }

        $profileFieldLabels = UserProfileActivity::profileFieldLabels();
        $changes = [];
        foreach ($data as $key => $newValue) {
            $oldValue = $user->getRawOriginal($key) ?? $user->$key ?? null;
            if ($key === 'avatar') {
                $oldStr = $oldValue ? __('userprofile::userprofile.profile.avatar_image') : '—';
                $newStr = $newValue ? __('userprofile::userprofile.profile.avatar_image') : '—';
                $avatarChanged = (string) $oldValue !== (string) $newValue;
                if ($avatarChanged && isset($profileFieldLabels[$key])) {
                    $changes[] = [
                        'field' => $key,
                        'label' => $profileFieldLabels[$key],
                        'from' => $oldStr,
                        'to' => $newStr,
                    ];
                }
            } else {
                $oldStr = $oldValue === null || $oldValue === '' ? null : (string) $oldValue;
                $newStr = $newValue === null || $newValue === '' ? null : (string) $newValue;
                if ($oldStr !== $newStr && isset($profileFieldLabels[$key])) {
                    $changes[] = [
                        'field' => $key,
                        'label' => $profileFieldLabels[$key],
                        'from' => $oldStr,
                        'to' => $newStr,
                    ];
                }
            }
        }

        $user->update($data);

        activity()
            ->causedBy($user)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip, 'changes' => $changes])
            ->log('updated profile details');

        return $user->fresh();
    }
}
