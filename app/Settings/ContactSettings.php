<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * ContactSettings - Kontakt podaci: telefoni, emailovi, linkovi društvenih mreža.
 */
class ContactSettings extends Settings
{
    public ?string $phone_mobile = null;

    public ?string $phone_fixed = null;

    public ?string $phone_fax = null;

    public ?string $email = null;

    public ?string $email_support = null;

    public ?string $address = null;

    public ?string $working_hours = null;

    public ?string $facebook_url = null;

    public ?string $instagram_url = null;

    public ?string $twitter_url = null;

    public ?string $linkedin_url = null;

    public ?string $youtube_url = null;

    public static function group(): string
    {
        return 'contact';
    }
}
