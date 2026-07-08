<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * PageAssignmentSettings - WordPress-style page assignments: koja CMS stranica je početna, kontakt, o nama.
 */
class PageAssignmentSettings extends Settings
{
    public ?int $homepage_page_id = null;

    public ?int $contact_page_id = null;

    public ?int $about_page_id = null;

    public ?int $blog_page_id = null;

    public static function group(): string
    {
        return 'page_assignment';
    }
}
