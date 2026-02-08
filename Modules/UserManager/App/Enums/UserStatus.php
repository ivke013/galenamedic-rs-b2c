<?php

namespace Modules\UserManager\App\Enums;

/**
 * Status naloga korisnika: aktivan, onemogućen, blokiran.
 * Koristi se u UserManager (toggle status, prikaz u listi).
 */
enum UserStatus: int
{
    case Active = 1;
    case Disabled = 2;
    case Banned = 3;

    /** Prevod za prikaz (Aktivan / Onemogućen / Blokiran). */
    public function label(): string
    {
        return match ($this) {
            self::Active => __('usermanager::usermanager.status_active'),
            self::Disabled => __('usermanager::usermanager.status_disabled'),
            self::Banned => __('usermanager::usermanager.status_banned'),
        };
    }

    /** CSS klasa za badge (success / warning / danger). */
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
