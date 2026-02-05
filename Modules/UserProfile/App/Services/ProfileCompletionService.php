<?php

namespace Modules\UserProfile\App\Services;

use Modules\UserManager\App\Models\User;

class ProfileCompletionService
{
    protected const PROFILE_FIELDS = [
        'first_name', 'last_name', 'email', 'address', 'city', 'zip_code',
        'country', 'contact_1', 'contact_2', 'website', 'jmbg',
    ];

    public function percentage(User $user): int
    {
        $total = count(self::PROFILE_FIELDS);
        $filled = $this->filledCount($user);

        return $total > 0 ? (int) round(($filled / $total) * 100) : 0;
    }

    public function filledCount(User $user): int
    {
        return collect(self::PROFILE_FIELDS)->filter(fn (string $key) => ! empty($user->$key))->count();
    }

    /**
     * @return array<int, string>
     */
    public function profileFields(): array
    {
        return self::PROFILE_FIELDS;
    }
}
