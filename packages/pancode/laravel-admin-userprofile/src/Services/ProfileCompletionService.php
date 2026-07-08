<?php

namespace PanCode\UserProfile\Services;

/**
 * @param object $user User model with profile attributes (first_name, last_name, email, etc.)
 */
class ProfileCompletionService
{
    protected const PROFILE_FIELDS = [
        'first_name', 'last_name', 'email', 'address', 'city', 'zip_code',
        'country', 'contact_1', 'contact_2', 'website', 'jmbg',
    ];

    public function percentage(object $user): int
    {
        $total = count(self::PROFILE_FIELDS);
        $filled = $this->filledCount($user);
        return $total > 0 ? (int) round(($filled / $total) * 100) : 0;
    }

    public function filledCount(object $user): int
    {
        return collect(self::PROFILE_FIELDS)->filter(fn (string $key) => ! empty($user->$key ?? null))->count();
    }

    /**
     * @return array<int, string>
     */
    public function profileFields(): array
    {
        return self::PROFILE_FIELDS;
    }
}
