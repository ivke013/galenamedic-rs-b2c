<?php

namespace Modules\Catalog\App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\AttributeValue;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Services\ProductService;

/**
 * API za scraper aplikaciju – kreiranje proizvoda sa varijacijama i uslovnim atributima.
 */
class ScraperProductController extends Controller
{
    public function __construct(
        protected ProductService $productService
    ) {}

    /**
     * Kreira konfigurabilni proizvod sa varijacijama i uslovnim atributima.
     *
     * POST /api/scraper/products
     *
     * Body (JSON):
     * {
     *   "name": "Naziv proizvoda",
     *   "sku": "SKU-001",
     *   "price": 99.99,
     *   "brand_id": 1,           // opciono
     *   "category_ids": [1, 2],  // opciono
     *   "variations": [
     *     { "Pakovanje": "Tuba", "Boje": "A1" },
     *     { "Pakovanje": "Tuba", "Boje": "A2" },
     *     { "Pakovanje": "Kapsula", "Boje": "B1" }
     *   ]
     * }
     *
     * Prvi ključ u variations = parent atribut, drugi = child (uslovno od prvog).
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'brand_id' => 'nullable|integer|exists:brands,id',
            'category_ids' => 'nullable|array',
            'category_ids.*' => 'integer|exists:categories,id',
            'variations' => 'required|array|min:1',
            'variations.*' => 'array',
        ]);

        $variations = $validated['variations'];
        if (empty($variations)) {
            return response()->json(['success' => false, 'message' => 'variations ne sme biti prazno'], 400);
        }

        $attrNames = array_keys(reset($variations));
        if (empty($attrNames)) {
            return response()->json(['success' => false, 'message' => 'Svaka varijacija mora imati atribute'], 400);
        }

        DB::beginTransaction();
        try {
            $attributes = [];
            $valueCache = [];

            foreach ($attrNames as $pos => $attrName) {
                $attr = Attribute::firstOrCreate(
                    ['name' => $attrName],
                    ['type' => 'select', 'is_filterable' => true]
                );
                $attributes[$attrName] = $attr;

                $uniqueValues = array_unique(array_filter(array_column($variations, $attrName)));
                foreach ($uniqueValues as $val) {
                    $val = trim((string) $val);
                    if ($val === '') continue;
                    $av = AttributeValue::firstOrCreate(
                        ['attribute_id' => $attr->id, 'value' => $val],
                        ['sort_order' => 0]
                    );
                    $valueCache[$attrName][$val] = $av;
                }
            }

            if (count($attrNames) >= 2 && \Schema::hasTable('attribute_value_dependencies')) {
                $parentName = $attrNames[0];
                $childName = $attrNames[1];
                $parentAttr = $attributes[$parentName];
                $childAttr = $attributes[$childName];

                $parentToChildren = [];
                foreach ($variations as $v) {
                    $pv = trim((string) ($v[$parentName] ?? ''));
                    $cv = trim((string) ($v[$childName] ?? ''));
                    if ($pv && $cv) {
                        $parentToChildren[$pv] = $parentToChildren[$pv] ?? [];
                        if (!in_array($cv, $parentToChildren[$pv])) {
                            $parentToChildren[$pv][] = $cv;
                        }
                    }
                }

                foreach ($parentToChildren as $parentVal => $childVals) {
                    $parentValueId = $valueCache[$parentName][$parentVal] ?? null;
                    if (!$parentValueId) continue;
                    $parentValueId = $parentValueId->id;

                    foreach ($childVals as $childVal) {
                        $childValueId = $valueCache[$childName][$childVal] ?? null;
                        if (!$childValueId) continue;
                        $childValueId = $childValueId->id;

                        DB::table('attribute_value_dependencies')->insertOrIgnore([
                            'parent_value_id' => $parentValueId,
                            'child_value_id' => $childValueId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }

            $productData = [
                'name' => $validated['name'],
                'sku' => $validated['sku'],
                'slug' => Str::slug($validated['name']) . '-' . substr(uniqid(), -6),
                'price' => (float) $validated['price'],
                'type' => Product::TYPE_CONFIGURABLE,
                'source' => Product::SOURCE_SCRAPING,
                'enabled' => false,
                'brand_id' => $validated['brand_id'] ?? null,
            ];
            $productData['category_ids'] = $validated['category_ids'] ?? [];

            $product = $this->productService->create($productData);

            $attributeIds = array_values(array_map(fn ($a) => $a->id, $attributes));
            $syncData = [];
            foreach ($attributeIds as $i => $id) {
                $syncData[$id] = ['position' => $i];
            }
            $product->configurableAttributes()->sync($syncData);

            foreach ($variations as $v) {
                $attrsForVariant = [];
                foreach ($attrNames as $name) {
                    $val = trim((string) ($v[$name] ?? ''));
                    if ($val && isset($valueCache[$name][$val])) {
                        $attrsForVariant[$attributes[$name]->id] = $val;
                    }
                }
                if (count($attrsForVariant) !== count($attrNames)) continue;

                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'sku' => $product->sku . '-' . implode('-', array_map(fn ($x) => Str::slug($x), array_values($attrsForVariant))),
                    'price' => $product->price,
                    'vat_rate' => $product->vat_rate ?? 20,
                    'enabled' => false,
                ]);
                foreach ($attrsForVariant as $attrId => $valStr) {
                    $variant->attributes()->attach($attrId, ['value' => $valStr]);
                }
            }

            DB::commit();
            return response()->json([
                'success' => true,
                'product_id' => $product->id,
                'variants_count' => $product->productVariants()->count(),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
