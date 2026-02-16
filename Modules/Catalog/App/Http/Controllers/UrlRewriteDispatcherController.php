<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;

/**
 * Magento-style URL rewrite dispatcher.
 * Resolves /{path} to the correct controller based on entity_type.
 */
class UrlRewriteDispatcherController extends Controller
{
    public function __construct(
        protected UrlRewriteService $urlRewriteService
    ) {}

    /**
     * Dispatch request path to the appropriate handler.
     */
    public function dispatch(Request $request, string $path): mixed
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $rewrite = $this->urlRewriteService->findByPath($path, $store->id);
        if (!$rewrite) {
            abort(404);
        }

        return match ($rewrite->entity_type) {
            UrlRewrite::ENTITY_CATEGORY => $this->showCategory($request, (int) $rewrite->entity_id),
            UrlRewrite::ENTITY_PRODUCT => abort(404), // TODO: ProductController when implemented
            UrlRewrite::ENTITY_CMS_PAGE => abort(404), // TODO: CmsPageController when implemented
            UrlRewrite::ENTITY_BLOG_POST => abort(404), // TODO: BlogController when implemented
            default => abort(404),
        };
    }

    protected function showCategory(Request $request, int $categoryId): View
    {
        return app(StorefrontCategoryController::class)->showById($request, $categoryId);
    }
}
