<?php

namespace Modules\Catalog\App\Actions;

use App\Activity\LogNames;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductBundleOption;
use Modules\Catalog\App\Models\ProductBundleSelection;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Services\ProductService;
use Modules\Media\App\Services\MediaService;
use Spatie\Activitylog\Models\Activity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RevertProductAction
{
    public function __construct(
        protected ProductService $productService,
        protected MediaService $mediaService
    ) {}

    public function execute(Product $product, int $activityId): array
    {
        $activity = Activity::where('id', $activityId)
            ->where('subject_type', $product->getMorphClass())
            ->where('subject_id', $product->id)
            ->firstOrFail();

        $properties = $activity->properties;
        $old = $properties?->get('old', []);
        if (!$properties || !$old || !isset($old['main'])) {
            return ['reverted' => false, 'message' => 'No revert data in this revision.'];
        }

        DB::transaction(function () use ($product, $old) {
            // Restore main product attributes (only columns that exist in DB)
            $mainAttrs = $old['main'] ?? [];
            if (!empty($mainAttrs)) {
                $fillable = $product->getFillable();
                $existingCols = array_flip(Schema::getColumnListing($product->getTable()));
                $updateData = array_intersect_key(
                    array_intersect_key($mainAttrs, array_flip($fillable)),
                    $existingCols
                );
                if (!empty($updateData)) {
                    $product->update($updateData);
                }
            }

            // Restore slug
            if (isset($old['slug']) && $old['slug'] !== null && $old['slug'] !== '') {
                $this->productService->syncProductSlugToUrlRewrite($product, $old['slug'], $product->getSlug(), false);
            }

            // Restore categories
            if (array_key_exists('category_ids', $old)) {
                $catData = $old['category_ids'] ?? [];
                if (is_array($catData)) {
                    $syncData = [];
                    foreach ($catData as $index => $item) {
                        $catId = is_array($item) ? (int) ($item['id'] ?? $item['category_id'] ?? 0) : (int) $item;
                        $pos = is_array($item) ? (int) ($item['position'] ?? $index) : $index;
                        if ($catId > 0) {
                            $syncData[$catId] = ['position' => $pos];
                        }
                    }
                    $product->categories()->sync($syncData ?: []);
                }
            }

            // Restore stores
            if (array_key_exists('store_ids', $old) && is_array($old['store_ids'])) {
                $this->productService->syncStores($product, array_values(array_filter(array_map('intval', $old['store_ids']))));
            }

            // Restore related/upsell/crosssell (preserve position order)
            if (array_key_exists('related_product_ids', $old) && is_array($old['related_product_ids'])) {
                $ids = $this->extractOrderedIds($old['related_product_ids']);
                $this->productService->syncRelatedProducts($product, $ids);
            }
            if (array_key_exists('upsell_product_ids', $old) && is_array($old['upsell_product_ids'])) {
                $ids = $this->extractOrderedIds($old['upsell_product_ids']);
                $this->productService->syncUpsellProducts($product, $ids);
            }
            if (array_key_exists('crosssell_product_ids', $old) && is_array($old['crosssell_product_ids'])) {
                $ids = $this->extractOrderedIds($old['crosssell_product_ids']);
                $this->productService->syncCrosssellProducts($product, $ids);
            }

            // Restore grouped products
            if ($product->type === Product::TYPE_GROUPED && array_key_exists('grouped_product_ids', $old) && is_array($old['grouped_product_ids'])) {
                $this->productService->syncGroupedProducts($product, $old['grouped_product_ids']);
            }

            // Restore bundle options
            if ($product->type === Product::TYPE_BUNDLE && array_key_exists('bundle_options', $old) && is_array($old['bundle_options'])) {
                $this->productService->syncBundleOptions($product, $old['bundle_options']);
            }

            // Restore configurable attributes
            if ($product->type === Product::TYPE_CONFIGURABLE && array_key_exists('configurable_attribute_ids', $old) && is_array($old['configurable_attribute_ids'])) {
                $syncData = [];
                foreach ($old['configurable_attribute_ids'] as $pos => $attrId) {
                    $attrId = (int) (is_array($attrId) ? ($attrId['id'] ?? $attrId['attribute_id'] ?? 0) : $attrId);
                    if ($attrId > 0) {
                        $syncData[$attrId] = ['position' => $pos];
                    }
                }
                $product->configurableAttributes()->sync($syncData);
            }

            // Restore variants (configurable)
            if ($product->type === Product::TYPE_CONFIGURABLE && array_key_exists('variants', $old) && is_array($old['variants'])) {
                $product->productVariants()->delete();
                foreach ($old['variants'] as $vData) {
                    $variant = ProductVariant::create([
                        'product_id' => $product->id,
                        'sku' => $vData['sku'] ?? '',
                        'price' => $vData['price'] ?? 0,
                        'special_price' => $vData['special_price'] ?? null,
                        'vat_rate' => $vData['vat_rate'] ?? null,
                        'stock_status' => $vData['stock_status'] ?? null,
                        'enabled' => $vData['enabled'] ?? true,
                        'weight' => $vData['weight'] ?? null,
                        'unit_of_measure_id' => $vData['unit_of_measure_id'] ?? null,
                        'short_description' => $vData['short_description'] ?? null,
                        'position' => (int) ($vData['position'] ?? 0),
                    ]);
                    if (!empty($vData['attributes']) && is_array($vData['attributes'])) {
                        $attrSync = [];
                        foreach ($vData['attributes'] as $attrId => $val) {
                            $attrId = (int) $attrId;
                            if ($attrId > 0) {
                                $attrSync[$attrId] = ['value' => (string) $val];
                            }
                        }
                        $variant->attributes()->sync($attrSync);
                    }
                    if (!empty($vData['image_media_id'])) {
                        $this->mediaService->attachMediaToModel($variant, (int) $vData['image_media_id'], 'images');
                    }
                }
            }

            // Restore product images
            if (array_key_exists('image_media_ids', $old) && is_array($old['image_media_ids'])) {
                $product->clearMediaCollection('images');
                $primaryId = $old['primary_image_id'] ?? null;
                foreach ($old['image_media_ids'] as $mediaId) {
                    $mediaId = (int) $mediaId;
                    if ($mediaId > 0 && $this->mediaService->getMedia($mediaId)) {
                        $this->mediaService->attachMediaToModel($product, $mediaId, 'images');
                    }
                }
                if ($primaryId) {
                    $images = $product->getMedia('images');
                    foreach ($images as $img) {
                        $srcId = $img->getCustomProperty('source_media_id') ?? $img->id;
                        $img->setCustomProperty('is_primary', (int) $srcId === (int) $primaryId);
                        $img->save();
                    }
                }
            }
        });

        return ['reverted' => true];
    }

    protected function extractOrderedIds(array $items): array
    {
        $withPos = [];
        foreach ($items as $index => $item) {
            $id = is_array($item) ? (int) ($item['id'] ?? $item['product_id'] ?? $item['related_product_id'] ?? 0) : (int) $item;
            $pos = is_array($item) ? (int) ($item['position'] ?? $index) : $index;
            if ($id > 0) {
                $withPos[] = ['id' => $id, 'position' => $pos];
            }
        }
        usort($withPos, fn ($a, $b) => $a['position'] <=> $b['position']);
        return array_column($withPos, 'id');
    }
}
