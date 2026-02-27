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
        if (!$page || !$page->isPublished()) {
            abort(404);
        }

        $page->load(['ogImage']);
        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
        $content = $this->cmsService->renderContent($page->content ?? '', $storeId);

        return view('cms::front.page', [
            'page' => $page,
            'renderedContent' => $content,
            'isPreview' => false,
        ]);
    }
}
