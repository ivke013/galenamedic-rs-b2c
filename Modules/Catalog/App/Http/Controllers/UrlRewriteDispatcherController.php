<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\BrandService;
use Modules\Catalog\App\Services\UrlRewriteService;

/**
 * Magento-style URL rewrite dispatcher.
 * Resolves /{path} to the correct controller based on entity_type.
 */
class UrlRewriteDispatcherController extends Controller
{
    public function __construct(
        protected UrlRewriteService $urlRewriteService,
        protected BrandService $brandService
    ) {}

    /**
     * Dispatch request path to the appropriate handler.
     */
    private const RESERVED_FIRST_SEGMENTS = ['admin', 'dashboard', 'login', 'register', 'api', 'user-profile', 'profile', 'auth'];

    public function dispatch(Request $request, string $path): mixed
    {
        if ($path !== '' && str_ends_with($path, '/')) {
            return redirect()->to('/'.rtrim($path, '/'), 301);
        }

        $firstSegment = explode('/', $path)[0] ?? '';
        if (in_array($firstSegment, self::RESERVED_FIRST_SEGMENTS, true)) {
            abort(404);
        }

        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            abort(404);
        }

        $rewrite = $this->urlRewriteService->findByPath($path, $store->id);

        // Fallback: /product/{id} when numeric (slug is only in url_rewrite)
        if (! $rewrite && str_starts_with($path, 'product/')) {
            $slugOrId = substr($path, strlen('product/'));
            if (is_numeric($slugOrId)) {
                $product = Product::where('id', (int) $slugOrId)->where('enabled', true)->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))->first();
                if ($product) {
                    return app(StorefrontProductController::class)->showById($request, $product->id);
                }
            }
        }

        // Fallback: if no url_rewrite for brend/{slug}, resolve brand by slug and sync rewrite
        if (! $rewrite && str_starts_with($path, BrandService::BRAND_PATH_PREFIX)) {
            $slugPart = substr($path, strlen(BrandService::BRAND_PATH_PREFIX));
            $brand = Brand::where('status', 'active')->where('slug', $slugPart)->first();
            if ($brand) {
                $this->brandService->syncBrandToUrlRewrite($brand);

                return app(StorefrontBrandController::class)->showById($request, $brand->id);
            }
        }

        // Fallback: blog/{slug} when no url_rewrite (e.g. blog posts not synced to url_rewrite)
        if (! $rewrite && str_starts_with($path, 'blog/')) {
            $slugPart = substr($path, strlen('blog/'));
            if ($slugPart !== '' && ! str_contains($slugPart, '/')) {
                $post = \Modules\Cms\App\Models\BlogPost::query()
                    ->where('slug', $slugPart)
                    ->where(fn ($q) => $q->where('store_id', $store->id)->orWhereNull('store_id'))
                    ->where('status', \Modules\Cms\App\Models\BlogPost::STATUS_PUBLISHED)
                    ->first();
                if ($post) {
                    return app(\Modules\Cms\App\Http\Controllers\BlogController::class)->showPost($request, (int) $post->id);
                }
            }
        }

        if (! $rewrite) {
            abort(404);
        }

        if (in_array($rewrite->redirect_type, UrlRewrite::REDIRECT_TYPES_WITH_TARGET, true)) {
            return redirect()->to('/'.$rewrite->target_path, $rewrite->redirect_type);
        }

        if (in_array($rewrite->redirect_type, UrlRewrite::REDIRECT_TYPES_STATUS_ONLY, true)) {
            abort((int) $rewrite->redirect_type);
        }

        return match ($rewrite->entity_type) {
            UrlRewrite::ENTITY_CATEGORY => $this->showCategory($request, (int) $rewrite->entity_id),
            UrlRewrite::ENTITY_BRAND => $this->showBrand($request, (int) $rewrite->entity_id),
            UrlRewrite::ENTITY_PRODUCT => app(StorefrontProductController::class)->showById($request, (int) $rewrite->entity_id),
            UrlRewrite::ENTITY_CMS_PAGE => app(\Modules\Cms\App\Http\Controllers\PageController::class)->show($request, (int) $rewrite->entity_id),
            UrlRewrite::ENTITY_BLOG_POST => app(\Modules\Cms\App\Http\Controllers\BlogController::class)->showPost($request, (int) $rewrite->entity_id),
            UrlRewrite::ENTITY_BLOG_CATEGORY => app(\Modules\Cms\App\Http\Controllers\BlogController::class)->showCategory($request, (int) $rewrite->entity_id),
            UrlRewrite::ENTITY_TAG => app(\Modules\Cms\App\Http\Controllers\BlogController::class)->showTag($request, (int) $rewrite->entity_id),
            default => abort(404),
        };
    }

    protected function showCategory(Request $request, int $categoryId): View|Response
    {
        return app(StorefrontCategoryController::class)->showById($request, $categoryId);
    }

    protected function showBrand(Request $request, int $brandId): View
    {
        return app(StorefrontBrandController::class)->showById($request, $brandId);
    }
}
