<?php

namespace Modules\UserManager\App\Enums;

enum UserStatus: int
{
    case Active = 1;
    case Disabled = 2;
    case Banned = 3;

    public function label(): string
    {
        return match ($this) {
            self::Active => __('usermanager::usermanager.status_active'),
            self::Disabled => __('usermanager::usermanager.status_disabled'),
            self::Banned => __('usermanager::usermanager.status_banned'),
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Active => 'badge-light-success',
            self::Disabled => 'badge-light-warning',
            self::Banned => 'badge-light-danger',
        };
    }

    public static function fromValue(?int $value): self
    {
        return self::tryFrom($value ?? 1) ?? self::Active;
    }
}
