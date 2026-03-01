<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Cms\App\Services\SeoService;
use Modules\Store\App\Models\Store;

class SeoController extends Controller
{
    public function __construct(
        protected SeoService $seoService
    ) {}

    public function sitemapIndex(): View
    {
        $this->authorize('seo.sitemap.view');
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $sitemaps = [];
        foreach ($stores as $store) {
            $indexFilename = 'sitemap-' . $store->id . '_index.xml';
            $legacyFilename = 'sitemap-' . $store->id . '.xml';
            $filename = Storage::disk('public')->exists($indexFilename) ? $indexFilename : $legacyFilename;
            if (Storage::disk('public')->exists($filename)) {
                $sitemaps[$store->id] = [
                    'store' => $store,
                    'url' => asset('storage/' . $filename),
                    'index' => str_ends_with($filename, '_index.xml'),
                ];
            }
        }
        return view('cms::admin.seo.sitemap.index', ['stores' => $stores, 'sitemaps' => $sitemaps]);
    }

    public function sitemapRegenerate(Request $request): RedirectResponse
    {
        $this->authorize('seo.sitemap.regenerate');
        $storeId = (int) $request->input('store_id');
        if (!$storeId) {
            return redirect()->back()->with('error', __('cms::cms.store_required'));
        }
        $store = Store::find($storeId);
        if (!$store) {
            return redirect()->back()->with('error', __('cms::cms.store_required'));
        }
        $this->seoService->generateSitemap($storeId);
        $legacyFile = 'sitemap-' . $storeId . '.xml';
        if (Storage::disk('public')->exists($legacyFile)) {
            Storage::disk('public')->delete($legacyFile);
        }
        $sitemapUrl = asset('storage/sitemap-' . $storeId . '_index.xml');
        return redirect()->back()
            ->with('success', __('cms::cms.sitemap_regenerated'))
            ->with('sitemap_url', $sitemapUrl);
    }

    public function sitemapRegenerateAjax(): JsonResponse
    {
        $this->authorize('seo.sitemap.regenerate');
        $stores = Store::query()->where('is_active', true)->get();
        foreach ($stores as $store) {
            $this->seoService->generateSitemap($store->id);
            $legacyFile = 'sitemap-' . $store->id . '.xml';
            if (Storage::disk('public')->exists($legacyFile)) {
                Storage::disk('public')->delete($legacyFile);
            }
        }
        return response()->json([
            'success' => true,
            'message' => __('cms::cms.sitemap_regenerated'),
        ]);
    }
}
