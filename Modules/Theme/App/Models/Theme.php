<?php

namespace Modules\Theme\App\Models;

use Illuminate\Database\Eloquent\Model;

class Theme extends Model
{
    /** Default storefront theme slug – cannot be deleted. */
    public const DEFAULT_STOREFRONT_SLUG = 'storefront-clasic';

    /** Default admin theme slug. */
    public const DEFAULT_ADMIN_SLUG = 'admin-default';

    protected $fillable = [
        'name',
        'title',
        'version',
        'author',
        'description',
        'path',
        'thumbnail',
        'type',
    ];

    public function getFullPathAttribute(): string
    {
        return base_path('themes') . '/' . $this->path;
    }

    public function isStorefront(): bool
    {
        return $this->type === 'storefront';
    }

    public function isAdmin(): bool
    {
        return $this->type === 'admin';
    }

    public function isDefaultStorefront(): bool
    {
        return $this->isStorefront() && $this->name === self::DEFAULT_STOREFRONT_SLUG;
    }

    public function isDefaultAdmin(): bool
    {
        return $this->isAdmin() && $this->name === self::DEFAULT_ADMIN_SLUG;
    }

    public static function getDefaultStorefrontSlug(): string
    {
        return self::DEFAULT_STOREFRONT_SLUG;
    }
}
