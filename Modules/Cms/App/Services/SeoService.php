<?php

namespace Modules\Cms\App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Cms\App\Models\BlogPost;
use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Models\Redirect;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Store\App\Models\Store;

class SeoService
{
    public function findRedirect(string $sourcePath, int $storeId): ?Redirect
    {
        $path = trim($sourcePath, '/');
        if ($path === '') {
            return null;
        }

        return Redirect::query()
            ->where('store_id', $storeId)
            ->where('source_path', $path)
            ->where('status', Redirect::STATUS_ACTIVE)
            ->first();
    }

    public function recordRedirectHit(Redirect $redirect): void
    {
        $redirect->incrementHits();
    }

    public function generateSitemap(int $storeId): string
    {
        $store = Store::findOrFail($storeId);
        $baseUrl = config('app.url');
        if ($store->domain ?? null) {
            $baseUrl = (request()->secure() ? 'https://' : 'http://') . $store->domain;
        }

        $urls = [];
        $urlRewrite = app(\Modules\Catalog\App\Services\UrlRewriteService::class);

        // CMS pages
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

        // Categories
        if (class_exists(Category::class)) {
            $categories = Category::query()
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $storeId))
                ->get();
            foreach ($categories as $cat) {
                $path = $urlRewrite->getPathForEntity(
                    \Modules\Catalog\App\Models\UrlRewrite::ENTITY_CATEGORY,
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
        }

        // Blog index
        $urls[] = [
            'loc' => $baseUrl . '/blog',
            'changefreq' => 'daily',
            'priority' => '0.8',
        ];

        // Blog posts (published)
        $blogPosts = BlogPost::query()
            ->where(fn ($q) => $q->where('store_id', $storeId)->orWhereNull('store_id'))
            ->where('status', BlogPost::STATUS_PUBLISHED)
            ->get();
        foreach ($blogPosts as $post) {
            if ($post->isPublished()) {
                $path = $urlRewrite->getPathForEntity(
                    \Modules\Catalog\App\Models\UrlRewrite::ENTITY_BLOG_POST,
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

        // Products
        if (class_exists(Product::class)) {
            $products = Product::query()
                ->where('enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $storeId))
                ->get();
            foreach ($products as $product) {
                $path = $product->getStorefrontPath($storeId);
                if ($path) {
                    $urls[] = [
                        'loc' => $baseUrl . '/' . $path,
                        'lastmod' => $product->updated_at?->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority' => '0.6',
                    ];
                }
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc']) . '</loc>' . "\n";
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
