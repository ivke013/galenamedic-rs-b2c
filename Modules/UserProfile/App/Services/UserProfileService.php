<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Modules\UserProfile\App\Support\UserProfileActivity;

/**
 * Servis za ažuriranje detalja profila (ime, email, adresa, avatar).
 * Računa razlike staro/novo, beleži ih u Spatie Activity log (userprofile), causer = onaj ko menja (admin ili sam korisnik).
 */
class UserProfileService
{
    public function __construct(
        protected AvatarService $avatarService
    ) {}

    /**
     * Ažurira detalje profila (ime, prezime, email, adresa, kontakt, avatar).
     * Računa promene, beleži u activity log i vraća ažuriranog korisnika.
     * Kada admin menja drugog korisnika, causer je admin (da bi se znalo ko je promenio).
     *
     * @param  array{first_name?: string|null, last_name?: string|null, email: string, address?: string|null, city?: string|null, zip_code?: string|null, country?: string|null, contact_1?: string|null, contact_2?: string|null, website?: string|null, jmbg?: string|null}  $data
     */
    public function updateProfileDetails(User $user, array $data, ?UploadedFile $avatarFile, bool $avatarRemove, string $ip): User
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
            $oldValue = $user->getRawOriginal($key) ?? $user->$key;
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

        $actor = Auth::user() instanceof User && Auth::id() !== $user->id ? Auth::user() : $user;
        activity()
            ->causedBy($actor)
            ->performedOn($user)
            ->useLog('userprofile')
            ->withProperties(['ip' => $ip, 'changes' => $changes])
            ->log('updated profile details');

        return $user->fresh();
    }
}
