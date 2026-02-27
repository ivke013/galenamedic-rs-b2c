<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Cms\App\Http\Requests\StorePageRequest;
use Modules\Cms\App\Http\Requests\UpdatePageRequest;
use Modules\Cms\App\Models\Page;
use Modules\Cms\App\Services\CmsService;
use Modules\Store\App\Models\Store;

class PageController extends Controller
{
    public function __construct(
        protected CmsService $cmsService,
        protected UrlRewriteService $urlRewriteService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Page::class);

        $query = Page::query()->with(['store', 'ogImage']);

        if ($request->filled('store_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('store_id', $request->store_id)->orWhereNull('store_id');
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('title', 'like', "%{$s}%")
                ->orWhere('slug', 'like', "%{$s}%"));
        }

        $sort = $request->input('sort', 'updated_at');
        $dir = $request->input('dir', 'desc');
        $query->orderBy($sort, $dir === 'asc' ? 'asc' : 'desc');

        $perPage = min(max((int) $request->input('per_page', 15), 10), 100);
        $pages = $query->paginate($perPage)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.pages.index', [
            'pages' => $pages,
            'stores' => $stores,
            'filters' => $request->only(['store_id', 'status', 'search', 'per_page', 'sort', 'dir']),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Page::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.pages.create', ['stores' => $stores]);
    }

    public function store(StorePageRequest $request): RedirectResponse|JsonResponse
    {
        // #region agent log
        \Log::debug('CMS Page store request', [
            'store_id_raw' => $request->input('store_id'),
            'store_id_type' => gettype($request->input('store_id')),
        ]);
        $validated = $request->validated();
        \Log::debug('CMS Page store validated', ['store_id' => $validated['store_id'] ?? null]);
        $page = $this->cmsService->createPage($validated);
        \Log::debug('CMS Page created', ['page_id' => $page->id, 'store_id_saved' => $page->store_id]);
        // #endregion

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('cms::cms.page_created'),
                'redirect' => route('cms.admin.pages.index'),
            ]);
        }

        return redirect()->route('cms.admin.pages.index')
            ->with('success', __('cms::cms.page_created'));
    }

    public function edit(Page $page): View
    {
        $this->authorize('update', $page);
        $page->load(['store', 'ogImage']);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.pages.edit', ['page' => $page, 'stores' => $stores]);
    }

    public function update(UpdatePageRequest $request, Page $page): RedirectResponse|JsonResponse
    {
        $result = $this->cmsService->updatePage($page, $request->validated());
        $redirectInfo = $result['redirect_info'] ?? null;

        if ($request->wantsJson() || $request->ajax()) {
            $payload = [
                'success' => true,
                'message' => __('cms::cms.page_updated'),
            ];
            if ($redirectInfo) {
                $payload['redirect_created'] = $redirectInfo['redirect_created'];
                $payload['redirect_from'] = $redirectInfo['redirect_from'];
                $payload['redirect_to'] = $redirectInfo['redirect_to'];
            }
            return response()->json($payload);
        }

        return redirect()->route('cms.admin.pages.index')
            ->with('success', __('cms::cms.page_updated'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        $this->authorize('delete', $page);
        $this->cmsService->deletePage($page);
        return redirect()->route('cms.admin.pages.index')
            ->with('success', __('cms::cms.page_deleted'));
    }

    public function checkSlug(Request $request): JsonResponse
    {
        $slug = (string) $request->query('slug', '');
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $excludePageId = $request->query('exclude_page_id') ? (int) $request->query('exclude_page_id') : null;

        if ($slug === '') {
            return response()->json(['available' => true]);
        }

        if ($storeId === null) {
            $store = Store::where('is_active', true)->first();
            $storeId = $store?->id ?? 0;
        }

        if ($storeId <= 0) {
            return response()->json(['available' => true]);
        }

        $path = trim($slug, '/');
        $available = $this->urlRewriteService->isPathAvailable(
            $path,
            $storeId,
            UrlRewrite::ENTITY_CMS_PAGE,
            $excludePageId
        );

        return response()->json(['available' => $available]);
    }

    public function preview(Page $page): View
    {
        $this->authorize('view', $page);
        $page->load(['ogImage']);
        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
        $content = $this->cmsService->renderContent($page->content ?? '', $storeId);
        return view('cms::front.page', [
            'page' => $page,
            'renderedContent' => $content,
            'isPreview' => true,
        ]);
    }
}
