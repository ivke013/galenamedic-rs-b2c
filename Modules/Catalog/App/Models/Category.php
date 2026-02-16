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

    /** Slug for this category in the given store (from category_store pivot). */
    public function getSlugForStore(?int $storeId): ?string
    {
        $pivot = $this->storePivot($storeId);
        return $pivot?->slug ?? null;
    }

    /**
     * Build recursive menu node for a category.
     */
    protected static function buildMenuNode(self $category, int $storeId): ?array
    {
        if (!$category->shouldShowInMenu($storeId)) {
            return null;
        }
        $slug = $category->getSlugForStore($storeId);
        if (!$slug) {
            return null;
        }
        $children = $category->children()
            ->forStore($storeId)
            ->get()
            ->sortBy(fn ($c) => $c->storePivot($storeId)?->position ?? 999)
            ->values();
        $childNodes = $children
            ->map(fn ($c) => static::buildMenuNode($c, $storeId))
            ->filter()
            ->values()
            ->all();
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $slug,
            'url' => route('storefront.category', ['slug' => $slug]),
            'children' => $childNodes,
        ];
    }

    /**
     * Menu tree for the given store. Uses store's root_category_id (Magento-style).
     * Top-level items = direct children of store's root. Supports unlimited nesting.
     * If root has no children, the root itself is shown (e.g. Default Category).
     */
    public static function getMenuTree(?int $storeId): \Illuminate\Support\Collection
    {
        $log = function ($msg, $data = []) {
            $line = json_encode(array_merge(['timestamp' => (int)(microtime(true)*1000), 'location' => 'Category::getMenuTree', 'message' => $msg], $data)) . "\n";
            @file_put_contents(base_path('.cursor/debug.log'), $line, FILE_APPEND);
        };

        if (!$storeId) {
            $log('early_exit', ['reason' => 'no_storeId', 'hypothesisId' => 'H3']);
            return collect();
        }
        $store = \Modules\Store\App\Models\Store::find($storeId);
        $root = $store?->rootCategory ?? static::getDefault();
        if (!$root) {
            $log('early_exit', ['reason' => 'no_root', 'storeId' => $storeId, 'rootCategoryId' => $store?->root_category_id, 'hypothesisId' => 'H3,H4']);
            return collect();
        }
        $root->loadMissing(['children' => fn ($q) => $q->forStore($storeId)]);
        $topLevel = $root->children
            ->sortBy(fn ($c) => $c->storePivot($storeId)?->position ?? 999);

        // #region agent log
        $log('root_loaded', ['rootId' => $root->id, 'rootName' => $root->name, 'topLevelCount' => $topLevel->count(), 'topLevelIds' => $topLevel->pluck('id')->all(), 'hypothesisId' => 'H4']);
        // #endregion

        $items = $topLevel
            ->map(fn ($c) => static::buildMenuNode($c, $storeId))
            ->filter()
            ->values();

        if ($items->isEmpty() && $topLevel->isNotEmpty()) {
            $first = $topLevel->first();
            $log('buildMenuNode_all_null', ['firstId' => $first->id, 'firstSlug' => $first->getSlugForStore($storeId), 'firstShouldShow' => $first->shouldShowInMenu($storeId), 'hypothesisId' => 'H5']);
        }

        if ($items->isEmpty()) {
            $rootNode = static::buildMenuNode($root, $storeId);
            $log('fallback', ['rootNodeResult' => $rootNode !== null, 'rootSlug' => $root->getSlugForStore($storeId), 'rootShouldShow' => $root->shouldShowInMenu($storeId), 'hypothesisId' => 'H3,H5']);
            if ($rootNode) {
                return collect([$rootNode]);
            }
            // Root has no pivot for this store but store explicitly chose it as root. Build fallback node.
            $slug = $root->getSlugForStore($storeId) ?: \Str::slug($root->name);
            if ($slug) {
                $rootNode = [
                    'id' => $root->id,
                    'name' => $root->name,
                    'slug' => $slug,
                    'url' => route('storefront.category', ['slug' => $slug]),
                    'children' => [],
                ];
                $log('fallback_root_manual', ['slug' => $slug, 'hypothesisId' => 'H3']);
                return collect([$rootNode]);
            }
            return collect();
        }

        return $items;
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
