<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Settings\PageAssignmentSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Http\Controllers\StorefrontHomeController;
use Modules\Cms\App\Http\Controllers\PageController as CmsPageController;
use Modules\Cms\App\Models\Page;

/**
 * Dispatches / to either assigned CMS page (if homepage_page_id set) or default storefront home.
 */
class HomepageController extends Controller
{
    public function __construct(
        protected PageAssignmentSettings $pageAssignment,
        protected CmsPageController $cmsPageController
    ) {}

    public function __invoke(Request $request): View
    {
        $pageId = $this->pageAssignment->homepage_page_id;
        if ($pageId) {
            $page = Page::find($pageId);
            if ($page && $page->isPublished()) {
                return $this->cmsPageController->show($request, (int) $pageId);
            }
        }

        return app(StorefrontHomeController::class)->index($request);
    }
}
