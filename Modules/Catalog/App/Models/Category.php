<?php

namespace Modules\Catalog\App\Models;

use Modules\Catalog\App\Services\ProductDescriptionHtmlUrlService;
use App\Activity\LogNames;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Category extends Model implements HasMedia
{
    use InteractsWithMedia, LogsActivity, SoftDeletes;

    public const DISPLAY_PRODUCTS = 'products';

    public const DISPLAY_PAGE = 'page';

    public const DISPLAY_PRODUCTS_AND_PAGE = 'products_and_page';

    public const SORT_POSITION = 'position';

    public const SORT_NAME = 'name';

    public const SORT_PRICE = 'price';

    public const SORT_NEWEST = 'newest';

    public const SORT_ON_SALE = 'on_sale';

    public const SORT_BESTSELLER = 'bestseller';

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

    public function customAttributes()
    {
        return $this->hasMany(CategoryCustomAttribute::class);
    }

    public function stores()
    {
        return $this->belongsToMany(\Modules\Store\App\Models\Store::class, 'category_store')
            ->using(CategoryStore::class)
            ->withPivot([
                'is_active', 'include_in_menu', 'slug', 'meta_title', 'meta_description', 'meta_robots',
                'og_image_override', 'og_image_media_id', 'canonical_override', 'seo_data', 'include_in_sitemap', 'faq_items',
                'description_above', 'description_below', 'h1_override', 'featured_snippet_paragraph', 'position', 'display_mode', 'sort_by',
                'hero_media_id', 'hero_image_url', 'hero_link_url', 'layout', 'subcategory_display', 'subcategory_columns', 'show_subcategories_above_products', 'subcategories_above_heading', 'product_columns', 'per_page',
                'filterable_attribute_ids', 'include_brand_in_filters', 'filter_show_counts', 'show_filter_sidebar', 'is_anchor', 'visible_from', 'visible_until',
                'gallery_media_ids', 'featured_product_ids', 'featured_products_columns', 'featured_products_heading', 'landing_cta_url', 'landing_cta_label',
            ])
            ->withTimestamps();
    }

    public function storePivot(?int $storeId)
    {
        if (! $storeId) {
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
        if (! $category->shouldShowInMenu($storeId)) {
            return null;
        }
        $slug = $category->getSlugForStore($storeId);
        if (! $slug) {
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
            'url' => route('storefront.url', ['path' => $slug]),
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
        if (! $storeId) {
            return collect();
        }
        $store = \Modules\Store\App\Models\Store::find($storeId);
        $root = $store?->rootCategory ?? static::getDefault();
        if (! $root) {
            return collect();
        }
        $root->loadMissing(['children' => fn ($q) => $q->forStore($storeId)]);
        $topLevel = $root->children
            ->sortBy(fn ($c) => $c->storePivot($storeId)?->position ?? 999);

        $items = $topLevel
            ->map(fn ($c) => static::buildMenuNode($c, $storeId))
            ->filter()
            ->values();

        if ($items->isEmpty()) {
            $rootNode = static::buildMenuNode($root, $storeId);
            if ($rootNode) {
                return collect([$rootNode]);
            }
            $slug = $root->getSlugForStore($storeId) ?: \Str::slug($root->name);
            if ($slug) {
                return collect([[
                    'id' => $root->id,
                    'name' => $root->name,
                    'slug' => $slug,
                    'url' => route('storefront.url', ['path' => $slug]),
                    'children' => [],
                ]]);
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

    /** Get this category ID and all descendant IDs (for anchor categories). */
    public function getDescendantIds(): array
    {
        $ids = [$this->id];
        $children = $this->children()->pluck('id');
        foreach ($children as $childId) {
            $child = static::find($childId);
            if ($child) {
                $ids = array_merge($ids, $child->getDescendantIds());
            }
        }

        return array_unique($ids);
    }

    public function getDescriptionAbove(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $html = $pivot ? ($pivot->description_above ?? null) : null;

        return ProductDescriptionHtmlUrlService::resolveForDisplay($html);
    }

    public function getDescriptionBelow(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $html = $pivot ? ($pivot->description_below ?? null) : null;

        return ProductDescriptionHtmlUrlService::resolveForDisplay($html);
    }

    public function getMetaTitle(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot ? ($pivot->meta_title ?? null) : null;

        return $v ?: $this->name;
    }

    public function getMetaDescription(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->meta_description ?? null) : null;
    }

    public function getMetaRobots(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->meta_robots ?? null) : null;
    }

    public function getOgImageOverride(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->og_image_override ?? null) : null;
    }

    /** Resolved OG image URL: og_image_override > og_image_media_id > category image. */
    public function getOgImageUrl(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $override = $pivot?->og_image_override ?? null;
        if (! empty($override)) {
            return str_starts_with($override, 'http') ? $override : url($override);
        }
        $mediaId = $pivot?->og_image_media_id ?? null;
        if ($mediaId) {
            $media = \Spatie\MediaLibrary\MediaCollections\Models\Media::find($mediaId);
            $url = $media?->getUrl();
            if ($url) {
                return str_starts_with($url, 'http') ? $url : url($url);
            }
        }
        $url = $this->getFirstMediaUrl('image');

        return $url ? (str_starts_with($url, 'http') ? $url : url($url)) : null;
    }

    public function getCanonicalOverride(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->canonical_override ?? null) : null;
    }

    public function getSeoData(?int $storeId = null): ?array
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $data = $pivot?->seo_data ?? null;

        return is_array($data) ? $data : (is_string($data) ? json_decode($data, true) : null);
    }

    public function getIncludeInSitemap(?int $storeId = null): bool
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? (bool) ($pivot->include_in_sitemap ?? true) : true;
    }

    /**
     * FAQ items for this category in the given store (from category_store pivot).
     * Returns array of [question, answer] or empty array.
     */
    public function getFaqItems(?int $storeId = null): array
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $items = $pivot?->faq_items ?? null;
        if (! is_array($items)) {
            return [];
        }

        return array_values(array_filter($items, fn ($i) => ! empty($i['question'] ?? '') || ! empty($i['answer'] ?? '')));
    }

    public function getHeroMediaId(?int $storeId = null): ?int
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->hero_media_id ?? null;

        return $v ? (int) $v : null;
    }

    public function getHeroImageUrl(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->hero_image_url ?? null) : null;
    }

    public function getHeroLinkUrl(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->hero_link_url ?? null) : null;
    }

    public function getLayout(?int $storeId = null): string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->layout ?? 'default') : 'default';
    }

    public function getSubcategoryDisplay(?int $storeId = null): string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? ($pivot->subcategory_display ?? 'grid') : 'grid';
    }

    public function getSubcategoryColumns(?int $storeId = null): int
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->subcategory_columns ?? 3;

        return max(2, min(6, (int) $v));
    }

    /** Whether to show subcategory tiles above products on the category page. */
    public function getShowSubcategoriesAboveProducts(?int $storeId = null): bool
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        if (! $pivot || ! isset($pivot->show_subcategories_above_products)) {
            return true;
        }

        return (bool) $pivot->show_subcategories_above_products;
    }

    /** Optional H2 above subcategory cards; null/empty = do not render. */
    public function getSubcategoriesAboveHeading(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->subcategories_above_heading ?? null;
        if (! is_string($v)) {
            return null;
        }
        $t = trim($v);

        return $t !== '' ? $t : null;
    }

    /** Custom H1 for category page. Null = use category name. */
    public function getH1Override(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->h1_override ?? null;
        $v = is_string($v) ? trim($v) : '';

        return $v !== '' ? $v : null;
    }

    /** Featured snippet paragraph (40–60 words / 250–320 chars). */
    public function getFeaturedSnippetParagraph(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->featured_snippet_paragraph ?? null;
        $v = is_string($v) ? trim($v) : '';

        return $v !== '' ? $v : null;
    }

    /** Products per page (12, 24, 36, 48). Null = use default 12. */
    public function getPerPage(?int $storeId = null): ?int
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->per_page ?? null;
        if ($v === null || $v === '') {
            return null;
        }
        $n = (int) $v;

        return $n > 0 && $n <= 48 ? $n : null;
    }

    /** Product grid columns (falls back to subcategory_columns when null). */
    public function getProductColumns(?int $storeId = null): int
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->product_columns ?? $pivot?->subcategory_columns ?? 3;

        return max(2, min(6, (int) $v));
    }

    /** Featured products grid columns on landing (default 3). */
    public function getFeaturedProductsColumns(?int $storeId = null): int
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->featured_products_columns ?? null;
        if ($v === null) {
            return 3;
        }

        return max(2, min(6, (int) $v));
    }

    public function getFilterableAttributeIds(?int $storeId = null): array
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $ids = $pivot?->filterable_attribute_ids ?? null;

        return is_array($ids) ? array_values(array_filter(array_map('intval', $ids))) : [];
    }

    public function getIncludeBrandInFilters(?int $storeId = null): bool
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? (bool) ($pivot->include_brand_in_filters ?? false) : false;
    }

    public function getFilterShowCounts(?int $storeId = null): bool
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? (bool) ($pivot->filter_show_counts ?? true) : true;
    }

    /** Whether to show the filter sidebar on the category page (commercial/listing view). */
    public function getShowFilterSidebar(?int $storeId = null): bool
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        if (! $pivot || ! isset($pivot->show_filter_sidebar)) {
            return true;
        }

        return (bool) $pivot->show_filter_sidebar;
    }

    public function getIsAnchor(?int $storeId = null): bool
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot ? (bool) ($pivot->is_anchor ?? true) : true;
    }

    public function getVisibleFrom(?int $storeId = null): ?\Carbon\Carbon
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot?->visible_from ?? null;
    }

    public function getVisibleUntil(?int $storeId = null): ?\Carbon\Carbon
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;

        return $pivot?->visible_until ?? null;
    }

    public function getGalleryMediaIds(?int $storeId = null): array
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $ids = $pivot?->gallery_media_ids ?? null;

        return is_array($ids) ? array_values(array_filter(array_map('intval', $ids))) : [];
    }

    public function getFeaturedProductIds(?int $storeId = null): array
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $ids = $pivot?->featured_product_ids ?? null;

        return is_array($ids) ? array_values(array_filter(array_map('intval', $ids))) : [];
    }

    /** Custom H2 for featured products block; null = use translation with category name. */
    public function getFeaturedProductsHeading(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->featured_products_heading ?? null;
        if (! is_string($v)) {
            return null;
        }
        $t = trim($v);

        return $t !== '' ? $t : null;
    }

    public function getLandingCtaUrl(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->landing_cta_url ?? null;

        return is_string($v) && trim($v) !== '' ? trim($v) : null;
    }

    public function getLandingCtaLabel(?int $storeId = null): ?string
    {
        $pivot = $storeId ? $this->storePivot($storeId) : null;
        $v = $pivot?->landing_cta_label ?? null;

        return is_string($v) && trim($v) !== '' ? trim($v) : null;
    }

    /** Whether this category is currently visible (within scheduling window). */
    public function isVisibleBySchedule(?int $storeId = null): bool
    {
        $now = now();
        $from = $this->getVisibleFrom($storeId);
        $until = $this->getVisibleUntil($storeId);
        if ($from && $now->lt($from)) {
            return false;
        }
        if ($until && $now->gt($until)) {
            return false;
        }

        return true;
    }

    /**
     * Whether this category is set to appear in the menu for the given store.
     * Default is true when no explicit value is stored.
     */
    public function getIncludeInMenu(?int $storeId): bool
    {
        if (! $storeId) {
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
        if (! $storeId) {
            return false;
        }
        $cur = $this;
        while ($cur) {
            $pivot = $cur->storePivot($storeId);
            if (! $pivot || ! ($pivot->include_in_menu ?? true)) {
                return false;
            }
            $cur = $cur->parent;
        }

        return true;
    }

    /** Whether this category is enabled for the store (active and within visibility schedule). */
    public function isEnabledForStore(?int $storeId): bool
    {
        if (! $storeId) {
            return false;
        }
        $pivot = $this->storePivot($storeId);
        if (! $pivot || ! ($pivot->is_active ?? true)) {
            return false;
        }

        return $this->isVisibleBySchedule($storeId);
    }

    /** Scope: categories that have a category_store row for the given store (optionally active only) */
    public function scopeForStore($query, ?int $storeId, bool $activeOnly = true)
    {
        if (! $storeId) {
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
