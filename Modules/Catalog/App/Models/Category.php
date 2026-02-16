<?php

namespace Modules\Catalog\App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;
use App\Activity\LogNames;

class Category extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity;

    public const DISPLAY_PRODUCTS = 'products';
    public const DISPLAY_PAGE = 'page';
    public const DISPLAY_PRODUCTS_AND_PAGE = 'products_and_page';

    public const SORT_POSITION = 'position';
    public const SORT_NAME = 'name';
    public const SORT_PRICE = 'price';
    public const SORT_NEWEST = 'newest';

    protected $fillable = [
        'parent_id', 'name', 'is_default', 'image_path',
    ];

    protected $casts = [
        'parent_id' => 'integer',
        'is_default' => 'boolean',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'parent_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName(LogNames::CATALOG);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('image')
            ->singleFile();
    }

    public function parent()
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Category::class, 'parent_id');
    }

    public function stores()
    {
        return $this->belongsToMany(\Modules\Store\App\Models\Store::class, 'category_store')
            ->using(CategoryStore::class)
            ->withPivot([
                'is_active', 'include_in_menu', 'slug', 'meta_title', 'meta_description',
                'description_above', 'description_below', 'position', 'display_mode', 'sort_by',
            ])
            ->withTimestamps();
    }

    public function storePivot(?int $storeId)
    {
        if (!$storeId) {
            return null;
        }
        return $this->stores()->where('stores.id', $storeId)->first()?->pivot;
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_category')
            ->withPivot('position')
            ->orderBy('product_category.position');
    }

    public function getDescriptionAbove(?int $storeId = null, ?string $locale = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $arr = $pivot ? ($pivot->description_above ?? []) : [];
        $locale = $locale ?? app()->getLocale();
        return $arr[$locale] ?? $arr[config('app.fallback_locale', 'en')] ?? null;
    }

    public function getDescriptionBelow(?int $storeId = null, ?string $locale = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $arr = $pivot ? ($pivot->description_below ?? []) : [];
        $locale = $locale ?? app()->getLocale();
        return $arr[$locale] ?? $arr[config('app.fallback_locale', 'en')] ?? null;
    }

    public function getMetaTitle(?int $storeId = null, ?string $locale = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $arr = $pivot ? ($pivot->meta_title ?? []) : [];
        $locale = $locale ?? app()->getLocale();
        $v = $arr[$locale] ?? $arr[config('app.fallback_locale', 'en')] ?? null;
        return $v ?: $this->name;
    }

    public function getMetaDescription(?int $storeId = null, ?string $locale = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $arr = $pivot ? ($pivot->meta_description ?? []) : [];
        $locale = $locale ?? app()->getLocale();
        return $arr[$locale] ?? $arr[config('app.fallback_locale', 'en')] ?? null;
    }

    /**
     * Whether this category is set to appear in the menu for the given store.
     * Default is true when no explicit value is stored.
     */
    public function getIncludeInMenu(?int $storeId): bool
    {
        if (!$storeId) {
            return true;
        }
        $pivot = $this->storePivot($storeId);
        return $pivot ? (bool) ($pivot->include_in_menu ?? true) : true;
    }

    public static function getDefault(): ?self
    {
        return static::where('is_default', true)->first();
    }

    /**
     * Whether this category should appear in the storefront menu for the given store.
     * Magento-style: category shows only if it AND all its ancestors have include_in_menu = true.
     */
    public function shouldShowInMenu(?int $storeId): bool
    {
        if (!$storeId) {
            return false;
        }
        $cur = $this;
        while ($cur) {
            $pivot = $cur->storePivot($storeId);
            if (!$pivot || !($pivot->include_in_menu ?? true)) {
                return false;
            }
            $cur = $cur->parent;
        }
        return true;
    }

    /** Scope: categories that have a category_store row for the given store (optionally active only) */
    public function scopeForStore($query, ?int $storeId, bool $activeOnly = true)
    {
        if (!$storeId) {
            return $query;
        }
        $query->whereHas('stores', function ($q) use ($storeId, $activeOnly) {
            $q->where('stores.id', $storeId);
            if ($activeOnly) {
                $q->where('category_store.is_active', true);
            }
        });
        return $query;
    }
}
