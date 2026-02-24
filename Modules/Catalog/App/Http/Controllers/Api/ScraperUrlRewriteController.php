<?php

namespace Modules\Catalog\App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\BrandService;
use Modules\Catalog\App\Services\UrlRewriteService;
use Modules\Store\App\Models\Store;

/**
 * API za scraper – kreiranje zapisa u url_rewrite tabeli.
 * Omogućava scraperu da kreira rewrite za proizvod i/ili brend slug.
 */
class ScraperUrlRewriteController extends Controller
{
    public function __construct(
        protected UrlRewriteService $urlRewriteService,
        protected BrandService $brandService
    ) {}

    /**
     * Kreira ili ažurira zapis u url_rewrite tabeli.
     *
     * POST /api/scraper/url-rewrites
     *
     * Body (JSON):
     * {
     *   "entity_type": "product",     // "product" | "brand"
     *   "entity_id": 123,
     *   "request_path": "product/moj-proizvod",  // puna putanja (opciono)
     *   "slug": "moj-proizvod",       // ako request_path nije prosleđen, gradimo putanju
     *   "store_id": 1,                // opciono – jedan store
     *   "store_ids": [1, 2]           // opciono – više store-ova (override store_id)
     * }
     */
    public function store(Request $request): JsonResponse
    {
        if (!Schema::hasTable('url_rewrite')) {
            return response()->json([
                'success' => false,
                'message' => 'Tabela url_rewrite ne postoji. Pokreni migracije.',
            ], 500);
        }

        $validated = $request->validate([
            'entity_type' => 'required|string|in:product,brand',
            'entity_id' => 'required|integer|min:1',
            'request_path' => 'nullable|string|max:500',
            'slug' => 'nullable|string|max:255',
            'store_id' => 'nullable|integer|exists:stores,id',
            'store_ids' => 'nullable|array',
            'store_ids.*' => 'integer|exists:stores,id',
        ]);

        $entityType = $validated['entity_type'];
        $entityId = (int) $validated['entity_id'];

        // Odredi request_path
        $requestPath = $validated['request_path'] ?? null;
        if (!$requestPath) {
            $slug = $validated['slug'] ?? null;
            if (!$slug) {
                $slug = $this->resolveSlugFromEntity($entityType, $entityId);
            }
            if (!$slug) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nijedan od request_path ili slug nije prosleđen, a entitet nema slug. Prosleđi slug ili request_path.',
                ], 400);
            }
            $slug = Str::slug($slug);
            if ($slug === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Slug ne može biti prazan.',
                ], 400);
            }
            $requestPath = $entityType === UrlRewrite::ENTITY_PRODUCT
                ? 'product/' . $slug
                : BrandService::BRAND_PATH_PREFIX . $slug;
        }

        $requestPath = trim($requestPath, '/');
        if ($requestPath === '') {
            return response()->json([
                'success' => false,
                'message' => 'request_path ne sme biti prazan.',
            ], 400);
        }

        // Validacija da entitet postoji
        if ($entityType === UrlRewrite::ENTITY_PRODUCT) {
            $entity = Product::find($entityId);
            if (!$entity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Proizvod sa ID ' . $entityId . ' ne postoji.',
                ], 404);
            }
        } else {
            $entity = Brand::find($entityId);
            if (!$entity) {
                return response()->json([
                    'success' => false,
                    'message' => 'Brend sa ID ' . $entityId . ' ne postoji.',
                ], 404);
            }
        }

        // Odredi store_ids
        $storeIds = $validated['store_ids'] ?? null;
        if ($storeIds !== null && $storeIds !== []) {
            $storeIds = array_values(array_unique($storeIds));
        } else {
            $singleStoreId = $validated['store_id'] ?? null;
            if ($singleStoreId !== null) {
                $storeIds = [$singleStoreId];
            } else {
                $storeIds = $entityType === UrlRewrite::ENTITY_PRODUCT
                    ? $entity->stores()->where('stores.is_active', true)->pluck('stores.id')->all()
                    : Store::where('is_active', true)->pluck('id')->all();
            }
        }

        if (empty($storeIds)) {
            return response()->json([
                'success' => false,
                'message' => 'Proizvod nije povezan ni sa jednim aktivnim store-om. Dodaj product_store ili prosleđi store_id/store_ids.',
            ], 400);
        }

        $created = [];
        foreach ($storeIds as $storeId) {
            try {
                $rewrite = $this->urlRewriteService->upsert(
                    $entityType,
                    $entityId,
                    $requestPath,
                    $storeId
                );
                $created[] = [
                    'store_id' => $storeId,
                    'request_path' => $rewrite->request_path,
                    'id' => $rewrite->id,
                ];
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Greška pri kreiranju rewrite-a za store ' . $storeId . ': ' . $e->getMessage(),
                ], 500);
            }
        }

        return response()->json([
            'success' => true,
            'message' => count($created) . ' zapis(a) kreirano ili ažurirano u url_rewrite.',
            'rewrites' => $created,
            'request_path' => $requestPath,
        ]);
    }

    protected function resolveSlugFromEntity(string $entityType, int $entityId): ?string
    {
        if ($entityType === UrlRewrite::ENTITY_PRODUCT) {
            $product = Product::find($entityId);
            return $product?->getSlug();
        }
        $brand = Brand::find($entityId);
        return $brand?->getSlug();
    }
}
