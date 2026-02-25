<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Modules\Catalog\App\Services\BrandService;
use Modules\Catalog\App\Services\UrlRewriteService;
use Spatie\Activitylog\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * Brand Model
 * 
 * ARHITEKTONSKI PRINCIPI:
 * - Translatable content (JSON strukture po jeziku)
 * - SEO optimizacija (slug, meta tags po jeziku)
 * - ActivityLog ready (spatie/laravel-activitylog)
 * 
 * @package Modules\Catalog\App\Models
 */
class Brand extends Model implements HasMedia
{
    use LogsActivity, InteractsWithMedia;

    /**
     * The attributes that are mass assignable.
     * 
     * @var array<int, string>
     */
    protected $fillable = [
        'name', 'slug', 'description', 'logo', 'meta_title', 'meta_description', 'seo_data', 'status', 'website_url', 'supplier_id',
    ];

    protected $casts = [
        'seo_data' => 'array',
    ];

    /**
     * Configure activity log options
     * 
     * @return LogOptions
     */
    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')->singleFile();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'slug', 'status'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(\App\Activity\LogNames::CATALOG);
    }

    /**
     * Get the products for the brand
     * 
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    /**
     * Get storefront URL path from url_rewrite for the given store (or current store).
     * Falls back to brend/{slug} if no rewrite exists.
     */
    public function getStorefrontPath(?int $storeId = null): ?string
    {
        $storeId = $storeId ?? (function_exists('currentStore') ? currentStore()?->id : null);
        if ($storeId) {
            $path = app(UrlRewriteService::class)->getPathForEntity(UrlRewrite::ENTITY_BRAND, (int) $this->id, $storeId);
            if ($path) {
                return $path;
            }
        }
        $slug = $this->getSlug();
        return $slug ? BrandService::BRAND_PATH_PREFIX . $slug : null;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function getMetaTitle(): ?string
    {
        return $this->meta_title ?: $this->name;
    }

    public function getMetaDescription(): ?string
    {
        return $this->meta_description ?: $this->description;
    }

    public function getSeoData(): array
    {
        return [
            'meta_title' => $this->getMetaTitle(),
            'meta_description' => $this->getMetaDescription(),
        ];
    }
}
