<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * SEOSettings - Default meta tags, og tags, sitemap settings
 * 
 * @package App\Settings
 */
class SEOSettings extends Settings
{
    public string $default_meta_title;
    public string $default_meta_description;
    public string $default_og_image;
    public bool $sitemap_enabled;
    public string $google_analytics_id;
    public string $google_tag_manager_id;

    public static function group(): string
    {
        return 'seo';
    }
}
