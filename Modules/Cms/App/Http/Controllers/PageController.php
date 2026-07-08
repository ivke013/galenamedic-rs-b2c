<?php

namespace Modules\Cms\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Services\CmsService;

class PageController extends Controller
{
    public function __construct(
        protected CmsService $cmsService
    ) {}

    public function show(Request $request, int $id): View
    {
        $page = $this->cmsService->findPageById($id);
        if (! $page || ! $page->isPublished()) {
            abort(404);
        }

        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
        $content = $this->cmsService->renderContent($page->content ?? '', $storeId);

        $slug = $page->slug ?? '';
        $isAbout = in_array($slug, ['o-nama', 'about', 'about-us'], true);
        $viewName = ($isAbout && view()->exists('theme::cms.about')) ? 'theme::cms.about' : 'cms::front.page';
        $pageType = $isAbout ? 'about' : 'cms_page';

        return view($viewName, [
            'page' => $page,
            'renderedContent' => $content,
            'isPreview' => false,
            'pageType' => $pageType,
        ]);
    }
}
