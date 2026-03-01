<?php

namespace Modules\Cms\App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Cms\App\Models\BlogCategory;
use Modules\Cms\App\Models\BlogPost;
use Modules\Cms\App\Models\BlogTag;
use Modules\Cms\App\Models\Page;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\BrandService;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Store\App\Models\Store;

/**
 * Enterprise sitemap: split by content type (pages, categories, products, blog, blog-categories,
 * brands, blog-tags) with sitemap index. Google limit: 50,000 URLs per sitemap.
 */
class SeoService
{
    private const URLS_PER_SITEMAP = 50000;

    /**
     * Generate enterprise sitemap (index + sub-sitemaps per type).
     * Writes files to storage/app/public. Returns the index XML (for backward compat).
     */
    public function generateSitemap(int $storeId): string
    {
        $store = Store::findOrFail($storeId);
        $baseUrl = $this->getBaseUrl($store);
        $urlRewrite = app(UrlRewriteService::class);

        $indexEntries = [];
        $prefix = 'sitemap-' . $storeId . '_';

        // 1. Pages sitemap (homepage + listings + CMS pages)
        $urls = array_merge(
            $this->collectHomepageUrl($baseUrl),
            $this->collectListingUrls($baseUrl),
            $this->collectPagesUrls($storeId, $baseUrl)
        );
        if (!empty($urls)) {
            $filename = $prefix . 'pages.xml';
            Storage::disk('public')->put($filename, $this->urlsToXml($urls));
            $indexEntries[] = ['loc' => asset('storage/' . $filename), 'lastmod' => now()->toAtomString()];
        }

        // 2. Brands sitemap
        $urls = $this->collectBrandsUrls($storeId, $baseUrl, $urlRewrite);
        if (!empty($urls)) {
            $filename = $prefix . 'brands.xml';
            Storage::disk('public')->put($filename, $this->urlsToXml($urls));
            $indexEntries[] = ['loc' => asset('storage/' . $filename), 'lastmod' => now()->toAtomString()];
        }

        // 3. Categories sitemap
        $urls = $this->collectCategoriesUrls($storeId, $baseUrl, $urlRewrite);
        if (!empty($urls)) {
            $filename = $prefix . 'categories.xml';
            Storage::disk('public')->put($filename, $this->urlsToXml($urls));
            $indexEntries[] = ['loc' => asset('storage/' . $filename), 'lastmod' => now()->toAtomString()];
        }

        // 4. Products sitemap (chunked if > 50k, with image sitemap)
        $productUrls = $this->collectProductsUrls($storeId, $baseUrl);
        $chunks = array_chunk($productUrls, self::URLS_PER_SITEMAP);
        foreach ($chunks as $i => $urls) {
            $suffix = count($chunks) > 1 ? '-' . ($i + 1) : '';
            $filename = $prefix . 'products' . $suffix . '.xml';
            Storage::disk('public')->put($filename, $this->urlsToXmlWithImages($urls));
            $indexEntries[] = ['loc' => asset('storage/' . $filename), 'lastmod' => now()->toAtomString()];
        }

        // 5. Blog sitemap (index + posts)
        $urls = $this->collectBlogUrls($storeId, $baseUrl, $urlRewrite);
        if (!empty($urls)) {
            $filename = $prefix . 'blog.xml';
            Storage::disk('public')->put($filename, $this->urlsToXml($urls));
            $indexEntries[] = ['loc' => asset('storage/' . $filename), 'lastmod' => now()->toAtomString()];
        }

        // 6. Blog categories sitemap
        $urls = $this->collectBlogCategoriesUrls($storeId, $baseUrl, $urlRewrite);
        if (!empty($urls)) {
            $filename = $prefix . 'blog-categories.xml';
            Storage::disk('public')->put($filename, $this->urlsToXml($urls));
            $indexEntries[] = ['loc' => asset('storage/' . $filename), 'lastmod' => now()->toAtomString()];
        }

        // 7. Blog tags sitemap
        $urls = $this->collectBlogTagsUrls($storeId, $baseUrl, $urlRewrite);
        if (!empty($urls)) {
            $filename = $prefix . 'blog-tags.xml';
            Storage::disk('public')->put($filename, $this->urlsToXml($urls));
            $indexEntries[] = ['loc' => asset('storage/' . $filename), 'lastmod' => now()->toAtomString()];
        }

        $indexXml = $this->buildIndexXml($indexEntries);
        $indexFilename = $prefix . 'index.xml';
        Storage::disk('public')->put($indexFilename, $indexXml);

        return $indexXml;
    }

    private function getBaseUrl(Store $store): string
    {
        $baseUrl = config('app.url');
        if ($store->domain ?? null) {
            $baseUrl = (request()->secure() ? 'https://' : 'http://') . $store->domain;
        }
        return rtrim($baseUrl, '/');
    }

    private function urlsToXml(array $urls): string
    {
        return $this->urlsToXmlWithImages($urls, false);
    }

    private function urlsToXmlWithImages(array $urls, bool $includeImages = true): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $ns = 'xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"';
        if ($includeImages) {
            $ns .= ' xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"';
        }
        $xml .= '<urlset ' . $ns . '>' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc']) . '</loc>' . "\n";
            if ($includeImages && !empty($u['images'])) {
                foreach ($u['images'] as $imgUrl) {
                    $xml .= '    <image:image>' . "\n";
                    $xml .= '      <image:loc>' . htmlspecialchars($imgUrl) . '</image:loc>' . "\n";
                    $xml .= '    </image:image>' . "\n";
                }
            }
            if (!empty($u['lastmod'])) {
                $xml .= '    <lastmod>' . $u['lastmod'] . '</lastmod>' . "\n";
            }
            $xml .= '    <changefreq>' . ($u['changefreq'] ?? 'weekly') . '</changefreq>' . "\n";
            $xml .= '    <priority>' . ($u['priority'] ?? '0.5') . '</priority>' . "\n";
            $xml .= '  </url>' . "\n";
        }
        $xml .= '</urlset>';
        return $xml;
    }

    private function buildIndexXml(array $entries): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($entries as $e) {
            $xml .= '  <sitemap>' . "\n";
            $xml .= '    <loc>' . htmlspecialchars($e['loc']) . '</loc>' . "\n";
            if (!empty($e['lastmod'])) {
                $xml .= '    <lastmod>' . $e['lastmod'] . '</lastmod>' . "\n";
            }
            $xml .= '  </sitemap>' . "\n";
        }
        $xml .= '</sitemapindex>';
        return $xml;
    }

    private function collectHomepageUrl(string $baseUrl): array
    {
        return [
            [
                'loc' => $baseUrl,
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'daily',
                'priority' => '1.0',
            ],
        ];
    }

    private function collectListingUrls(string $baseUrl): array
    {
        $paths = ['brendovi', 'pretraga', 'search'];
        $urls = [];
        foreach ($paths as $path) {
            $urls[] = [
                'loc' => $baseUrl . '/' . $path,
                'lastmod' => now()->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.6',
            ];
        }
        return $urls;
    }

    private function collectPagesUrls(int $storeId, string $baseUrl): array
    {
        $urls = [];
        $pages = Page::query()
            ->where(fn ($q) => $q->where('store_id', $storeId)->orWhereNull('store_id'))
            ->where('status', Page::STATUS_PUBLISHED)
            ->get();
        foreach ($pages as $page) {
            if ($page->isPublished()) {
                $urls[] = [
                    'loc' => $baseUrl . '/' . trim($page->slug, '/'),
                    'lastmod' => $page->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        }
        return $urls;
    }

    private function collectCategoriesUrls(int $storeId, string $baseUrl, \Modules\Catalog\App\Services\UrlRewriteService $urlRewrite): array
    {
        $urls = [];
        if (!class_exists(Category::class)) {
            return $urls;
        }
        $categories = Category::query()
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $storeId))
            ->get();
        foreach ($categories as $cat) {
            $path = $urlRewrite->getPathForEntity(
                UrlRewrite::ENTITY_CATEGORY,
                $cat->id,
                $storeId
            );
            if ($path) {
                $urls[] = [
                    'loc' => $baseUrl . '/' . $path,
                    'lastmod' => $cat->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ];
            }
        }
        return $urls;
    }

    private function collectBrandsUrls(int $storeId, string $baseUrl, UrlRewriteService $urlRewrite): array
    {
        $urls = [];
        if (!class_exists(Brand::class)) {
            return $urls;
        }
        $brands = Brand::query()
            ->where('status', 'active')
            ->get();
        foreach ($brands as $brand) {
            $path = $urlRewrite->getPathForEntity(UrlRewrite::ENTITY_BRAND, $brand->id, $storeId)
                ?? (($slug = $brand->getSlug()) ? BrandService::BRAND_PATH_PREFIX . $slug : null);
            if ($path) {
                $urls[] = [
                    'loc' => $baseUrl . '/' . $path,
                    'lastmod' => $brand->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ];
            }
        }
        return $urls;
    }

    private function collectProductsUrls(int $storeId, string $baseUrl): array
    {
        $urls = [];
        if (!class_exists(Product::class)) {
            return $urls;
        }
        $products = Product::query()
            ->where('enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $storeId))
            ->get();
        foreach ($products as $product) {
            $path = $product->getStorefrontPath($storeId);
            if ($path) {
                $images = [];
                foreach ($product->getMedia('images') as $media) {
                    $imgUrl = $media->getUrl();
                    if ($imgUrl) {
                        $images[] = str_starts_with($imgUrl, 'http') ? $imgUrl : url($imgUrl);
                    }
                }
                $urls[] = [
                    'loc' => $baseUrl . '/' . $path,
                    'lastmod' => $product->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                    'images' => $images,
                ];
            }
        }
        return $urls;
    }

    private function collectBlogUrls(int $storeId, string $baseUrl, UrlRewriteService $urlRewrite): array
    {
        $urls = [];
        $blogLastmod = BlogPost::query()
            ->where(fn ($q) => $q->where('store_id', $storeId)->orWhereNull('store_id'))
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->max('updated_at');
        $urls[] = [
            'loc' => $baseUrl . '/blog',
            'lastmod' => $blogLastmod ? Carbon::parse($blogLastmod)->toAtomString() : now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '0.8',
        ];
        $blogPosts = BlogPost::query()
            ->where(fn ($q) => $q->where('store_id', $storeId)->orWhereNull('store_id'))
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->get();
        foreach ($blogPosts as $post) {
            if ($post->isPublished()) {
                $path = $urlRewrite->getPathForEntity(
                    UrlRewrite::ENTITY_BLOG_POST,
                    $post->id,
                    $storeId
                );
                if ($path) {
                    $urls[] = [
                        'loc' => $baseUrl . '/' . $path,
                        'lastmod' => $post->updated_at?->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.7',
                    ];
                }
            }
        }
        return $urls;
    }

    private function collectBlogCategoriesUrls(int $storeId, string $baseUrl, \Modules\Catalog\App\Services\UrlRewriteService $urlRewrite): array
    {
        $urls = [];
        $categories = BlogCategory::query()
            ->where(fn ($q) => $q->where('store_id', $storeId)->orWhereNull('store_id'))
            ->get();
        foreach ($categories as $cat) {
            $path = $urlRewrite->getPathForEntity(
                UrlRewrite::ENTITY_BLOG_CATEGORY,
                $cat->id,
                $storeId
            );
            if ($path) {
                $urls[] = [
                    'loc' => $baseUrl . '/' . $path,
                    'lastmod' => $cat->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.7',
                ];
            }
        }
        return $urls;
    }

    private function collectBlogTagsUrls(int $storeId, string $baseUrl, UrlRewriteService $urlRewrite): array
    {
        $urls = [];
        if (!class_exists(BlogTag::class)) {
            return $urls;
        }
        $tags = BlogTag::forStore($storeId)->get();
        foreach ($tags as $tag) {
            $path = $urlRewrite->getPathForEntity(UrlRewrite::ENTITY_TAG, $tag->id, $storeId);
            if ($path) {
                $urls[] = [
                    'loc' => $baseUrl . '/' . $path,
                    'lastmod' => $tag->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.6',
                ];
            }
        }
        return $urls;
    }

    public function getSchemaOrganization(?Store $store = null): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $store?->name ?? config('app.name'),
            'url' => config('app.url'),
        ];
    }

    public function getSchemaWebSite(?Store $store = null): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $store?->name ?? config('app.name'),
            'url' => config('app.url'),
        ];
    }

    public function getSchemaBreadcrumb(array $items): array
    {
        $list = [];
        foreach ($items as $i => $item) {
            $list[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $item['name'],
                'item' => $item['url'] ?? null,
            ];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }
}
