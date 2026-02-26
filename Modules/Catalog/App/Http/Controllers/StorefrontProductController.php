<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Brand;
use Modules\Catalog\App\Services\ProductQuestionService;
use Modules\Core\App\Entities\Country;

class StorefrontProductController extends Controller
{
    public function __construct(
        protected ProductQuestionService $questionService
    ) {}

    private function getReviewData(int $storeId, int $productId, string $sort = 'newest'): array
    {
        if (!class_exists(\Modules\Reviews\App\Repositories\ProductReviewRepository::class)) {
            return ['aggregate' => null, 'reviews' => null, 'schema' => [], 'sort' => $sort];
        }
        $repo = app(\Modules\Reviews\App\Repositories\ProductReviewRepository::class);
        $aggregate = $repo->getAggregate($storeId, $productId);
        $validSort = in_array($sort, ['newest', 'highest', 'lowest', 'most_helpful'], true) ? $sort : 'newest';
        $reviews = $repo->getApprovedForProduct($storeId, $productId, 10, 1, $validSort);
        $schemaMax = (int) config('reviews.schema_reviews_max', 5);
        $schema = $repo->getForSchema($storeId, $productId, $schemaMax);

        return ['aggregate' => $aggregate, 'reviews' => $reviews, 'schema' => $schema, 'sort' => $validSort];
    }

    /**
     * Show product page by ID.
     */
    public function showById(Request $request, int $productId): View
    {
        $store = function_exists('currentStore') ? currentStore() : null;
        if (!$store) {
            abort(404);
        }

        $product = Product::query()
            ->with(['brand', 'configurableAttributes.values', 'parent', 'media'])
            ->where('id', $productId)
            ->where('enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->firstOrFail();

        // If this is a variant (child) of a configurable product, show the parent page
        if ($product->parent_id && $product->parent && $product->parent->type === Product::TYPE_CONFIGURABLE) {
            $parent = $product->parent;
            if ($parent->enabled && $parent->stores()->where('stores.id', $store->id)->exists()) {
                $product = Product::query()
                    ->with(['brand', 'configurableAttributes.values', 'parent', 'media'])
                    ->where('id', $parent->id)
                    ->where('enabled', true)
                    ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                    ->firstOrFail();
            }
        }

        if ($product->isConfigurable()) {
            $variants = $product->productVariants()
                ->where('enabled', true)
                ->with(['attributes', 'media'])
                ->orderBy('position')
                ->get();
            $product->setRelation('configurableChildren', $variants);
        }

        if ($product->isGrouped()) {
            $grouped = $product->groupedProducts()
                ->where('products.enabled', true)
                ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
                ->with('media')
                ->orderBy('product_grouped.position')
                ->get();
            $product->setRelation('groupedProductsList', $grouped);
        }

        if ($product->isBundle()) {
            $product->load(['bundleOptions.selections.product']);
            foreach ($product->bundleOptions as $option) {
                foreach ($option->selections as $selection) {
                    $p = $selection->product;
                    if ($p && $p->isConfigurable()) {
                        $variants = $p->productVariants()
                            ->where('enabled', true)
                            ->with('attributes')
                            ->orderBy('position')
                            ->get();
                        $p->setRelation('bundleChildVariants', $variants);
                    }
                }
            }
        }

        $relatedProducts = $product->relatedProducts()
            ->where('products.enabled', true)
            ->whereHas('stores', fn ($q) => $q->where('stores.id', $store->id))
            ->get();

        $canEdit = auth()->check();
        $brands = $canEdit ? Brand::where('status', 'active')->orderBy('name')->get() : collect();
        $countries = $canEdit && class_exists(Country::class) ? Country::active()->sorted()->get() : collect();
        $drawerRoutes = $canEdit ? [
            'categoriesTree' => route('catalog.categories.tree'),
            'productsSearch' => route('catalog.products.search'),
        ] : [];

        $productQuestions = $this->questionService->getVisibleForProduct($product->id, $store->id, 5, 0);
        $productQuestionsTotal = $this->questionService->countVisibleForProduct($product->id, $store->id);
        $productQuestionSchema = $this->questionService->getForSchema($product->id, $store->id, 8);

        $reviewSort = $request->input('sort', 'newest');
        $reviewData = $this->getReviewData($store->id, $product->id, $reviewSort);

        return view('product', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'canEdit' => $canEdit,
            'brands' => $brands,
            'countries' => $countries,
            'drawerRoutes' => $drawerRoutes,
            'productQuestions' => $productQuestions,
            'productQuestionsTotal' => $productQuestionsTotal,
            'productQuestionSchema' => $productQuestionSchema,
            'productReviewAggregate' => $reviewData['aggregate'],
            'productReviews' => $reviewData['reviews'],
            'productReviewSchema' => $reviewData['schema'],
            'productReviewsSort' => $reviewData['sort'],
        ]);
    }
}
