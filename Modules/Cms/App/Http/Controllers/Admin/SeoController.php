<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\StoreRedirectRequest;
use Modules\Cms\App\Http\Requests\UpdateRedirectRequest;
use Modules\Cms\App\Models\Redirect;
use Modules\Cms\App\Services\SeoService;
use Modules\Store\App\Models\Store;

class SeoController extends Controller
{
    public function __construct(
        protected SeoService $seoService
    ) {}

    public function redirectsIndex(Request $request): View
    {
        $this->authorize('seo.redirects.view');
        $query = Redirect::query()->with('store');
        if ($request->filled('store_id')) {
            $query->where('store_id', $request->store_id);
        }
        $redirects = $query->orderByDesc('created_at')->paginate(20)->withQueryString();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.seo.redirects.index', [
            'redirects' => $redirects,
            'stores' => $stores,
            'filters' => $request->only(['store_id']),
        ]);
    }

    public function redirectsCreate(): View
    {
        $this->authorize('seo.redirects.create');
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.seo.redirects.create', ['stores' => $stores]);
    }

    public function redirectsStore(StoreRedirectRequest $request): RedirectResponse
    {
        Redirect::create($request->validated());
        return redirect()->route('cms.admin.redirects.index')
            ->with('success', __('cms::cms.redirect_created'));
    }

    public function redirectsEdit(Redirect $redirect): View
    {
        $this->authorize('seo.redirects.update');
        $redirect->load('store');
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.seo.redirects.edit', ['redirect' => $redirect, 'stores' => $stores]);
    }

    public function redirectsUpdate(UpdateRedirectRequest $request, Redirect $redirect): RedirectResponse
    {
        $redirect->update($request->validated());
        return redirect()->route('cms.admin.redirects.index')
            ->with('success', __('cms::cms.redirect_updated'));
    }

    public function redirectsDestroy(Redirect $redirect): RedirectResponse
    {
        $this->authorize('seo.redirects.delete');
        $redirect->delete();
        return redirect()->route('cms.admin.redirects.index')
            ->with('success', __('cms::cms.redirect_deleted'));
    }

    public function sitemapIndex(): View
    {
        $this->authorize('seo.sitemap.view');
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        return view('cms::admin.seo.sitemap.index', ['stores' => $stores]);
    }

    public function sitemapRegenerate(Request $request): RedirectResponse
    {
        $this->authorize('seo.sitemap.regenerate');
        $storeId = (int) $request->input('store_id');
        if (!$storeId) {
            return redirect()->back()->with('error', __('cms::cms.store_required'));
        }
        $xml = $this->seoService->generateSitemap($storeId);
        Storage::disk('public')->put('sitemap-' . $storeId . '.xml', $xml);
        return redirect()->back()->with('success', __('cms::cms.sitemap_regenerated'));
    }
}
