<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\UrlRewrite;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Media\App\Services\MediaService;
use Modules\Store\App\Models\Store;

class CategoryController extends Controller
{
    public function __construct(
        protected CategoryService $categoryService,
        protected MediaService $mediaService
    ) {}

    public function suggestSlug(Request $request): JsonResponse
    {
        $parentId = $request->query('parent_id') ? (int) $request->query('parent_id') : null;
        $name = (string) $request->query('name', '');
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $excludeCategoryId = $request->query('exclude_category_id') ? (int) $request->query('exclude_category_id') : null;

        if (!$storeId) {
            return response()->json(['slug' => \Illuminate\Support\Str::slug($name) ?: 'category']);
        }

        $slug = $this->categoryService->suggestSlugForStore($parentId, $name, $storeId, $excludeCategoryId);
        return response()->json(['slug' => $slug]);
    }

    public function checkSlug(Request $request): JsonResponse
    {
        $slug = $request->query('slug', '');
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $excludeCategoryId = $request->query('exclude_category_id') ? (int) $request->query('exclude_category_id') : null;

        if (!$storeId || !$slug) {
            return response()->json(['available' => true]);
        }

        $slug = $this->categoryService->normalizeSlug($slug);
        $query = DB::table('category_store')
            ->where('store_id', $storeId)
            ->where('slug', $slug);
        if ($excludeCategoryId !== null) {
            $query->where('category_id', '!=', $excludeCategoryId);
        }
        $taken = $query->exists();

        return response()->json(['available' => !$taken]);
    }

    public function index(): View
    {
        $defaultCategory = Category::getDefault();
        $stores = collect();
        try {
            $stores = Store::query()->with('rootCategory')->where('is_active', true)->orderBy('name')->get();
        } catch (\Throwable $e) {
            // Store module may not be installed
        }
        return view('catalog::categories.index', [
            'defaultCategoryId' => $defaultCategory?->id,
            'stores' => $stores,
        ]);
    }

    public function tree(Request $request): JsonResponse
    {
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;

        if ($storeId) {
            $store = Store::find($storeId);
            $rootCategory = $store?->rootCategory;
            if ($rootCategory) {
                $rootCategory->loadCount('products');
            }
            $roots = $rootCategory
                ? collect([$rootCategory])
                : collect();
        } else {
            $roots = Category::with('children')
                ->withCount('products')
                ->whereNull('parent_id')
                ->orderBy('id')
                ->get();
        }

        foreach ($roots as $root) {
            $this->loadChildrenRecursive($root, $storeId);
        }

        $nodes = $this->buildTreeNodes($roots->values(), $storeId);
        return response()->json($nodes);
    }

    protected function loadChildrenRecursive(Category $category, ?int $storeId): void
    {
        if ($storeId) {
            $children = Category::withCount('products')
                ->where('parent_id', $category->id)
                ->get();
            $positions = DB::table('category_store')
                ->where('store_id', $storeId)
                ->whereIn('category_id', $children->pluck('id'))
                ->pluck('position', 'category_id');
            $children = $children->sortBy(fn ($c) => $positions[$c->id] ?? $c->id)->values();
            $category->setRelation('children', $children);
        } else {
            $category->load(['children' => function ($q) {
                $q->withCount('products')->orderBy('id');
            }]);
        }
        foreach ($category->children as $child) {
            $this->loadChildrenRecursive($child, $storeId);
        }
    }

    protected function buildTreeNodes($categories, ?int $storeId, bool $isRoot = true, ?int $rootId = null): array
    {
        return $categories->map(function (Category $cat) use ($storeId, $isRoot, $rootId) {
            $currentRootId = $isRoot ? $cat->id : $rootId;
            $hasChildren = $cat->relationLoaded('children') && $cat->children->isNotEmpty();
            $nodeType = $isRoot ? 'root' : ($hasChildren ? 'folder' : 'default');
            $count = (int) ($cat->products_count ?? 0);
            $text = $cat->name . ' (' . $count . ')';
            $node = [
                'id' => (string) $cat->id,
                'text' => $text,
                'type' => $nodeType,
                'state' => ['opened' => $isRoot],
                'li_attr' => [
                    'data-type' => $nodeType,
                    'data-root-id' => (string) $currentRootId,
                    'data-is-default' => $cat->is_default ? '1' : '0',
                    'data-parent-id' => (string) ($cat->parent_id ?? ''),
                ],
            ];
            if ($hasChildren) {
                $node['children'] = $this->buildTreeNodes($cat->children, $storeId, false, $currentRootId);
            } else {
                $node['children'] = [];
            }
            return $node;
        })->values()->all();
    }

    public function show(Request $request, Category $category): JsonResponse
    {
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $category->load('products');

        $pivot = $category->storePivot($storeId);
        if (!$pivot) {
            $firstStore = $category->stores()->first();
            if ($firstStore) {
                $pivot = $category->storePivot($firstStore->id);
            }
        }
        $storeIds = [];
        $rootCategory = null;
        $storesInTree = [];
        try {
            $storeIds = $this->categoryService->getStoreIdsForCategoryTree($category);
            $root = $this->categoryService->getTreeRootForCategory($category);
            if ($root) {
                $rootCategory = ['id' => $root->id, 'name' => $root->name];
                $storesInTree = Store::query()
                    ->where('root_category_id', $root->id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name'])
                    ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])
                    ->values()
                    ->all();
            }
        } catch (\Throwable $e) {
        }

        $breadcrumb = $this->categoryService->getBreadcrumb($category);
        $slug = $pivot?->slug;
        $previewUrl = $slug ? route('storefront.url', ['path' => $slug]) : null;

        return response()->json([
            'id' => $category->id,
            'parent_id' => $category->parent_id,
            'breadcrumb' => $breadcrumb,
            'root_category' => $rootCategory,
            'stores_in_tree' => $storesInTree,
            'name' => $category->name,
            'store_ids' => $storeIds,
            'slug' => $slug,
            'preview_url' => $previewUrl,
            'enabled' => $pivot?->is_active ?? true,
            'include_in_menu' => (bool) ($pivot?->include_in_menu ?? false),
            'is_default' => $category->is_default,
            'image_url' => $category->getFirstMediaUrl('image'),
            'description_above' => $pivot?->description_above ?? '',
            'description_below' => $pivot?->description_below ?? '',
            'display_mode' => $pivot?->display_mode ?? 'products_and_page',
            'sort_by' => $pivot?->sort_by ?? 'position',
            'meta_title' => $pivot?->meta_title ?? '',
            'meta_description' => $pivot?->meta_description ?? '',
            'products' => $category->products->map(function (Product $p) use ($storeId) {
                $storeIdForUrl = $storeId ?? Store::query()->where('is_active', true)->orderBy('id')->value('id');
                $path = $storeIdForUrl
                    ? UrlRewrite::where('entity_type', UrlRewrite::ENTITY_PRODUCT)
                        ->where('entity_id', $p->id)
                        ->where('store_id', $storeIdForUrl)
                        ->value('request_path')
                    : null;
                $path = $path ?: ($p->slug ?: 'p/' . $p->id);
                $storefrontUrl = route('storefront.url', ['path' => $path]);
                $priceFormatted = $p->price !== null ? number_format($p->price / 100, 2, ',', ' ') : '—';
                return [
                    'id' => $p->id,
                    'name' => $p->getName(),
                    'sku' => $p->sku ?? '—',
                    'type' => $p->type ?? 'simple',
                    'price' => $priceFormatted,
                    'position' => $p->pivot->position ?? 0,
                    'edit_url' => route('catalog.products.edit', $p),
                    'storefront_url' => $storefrontUrl,
                ];
            })->values(),
            'products_count' => $category->products->count(),
            'children_count' => $category->children()->count(),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => 'nullable|exists:categories,id',
            'name' => 'required|string|max:255',
            'store_id' => 'nullable|exists:stores,id',
            'image_media_id' => 'nullable|integer|exists:media,id',
        ]);

        $category = $this->categoryService->create([
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $validated['name'],
        ]);

        // Magento-style: attach to stores whose root contains the parent
        $storeIds = $this->categoryService->getStoreIdsForNewCategory($category->parent_id);
        foreach ($storeIds as $sid) {
            $this->categoryService->attachToStore($category, $sid);
        }
        // Ensure attachment to requested store (e.g. when getStoreIdsForNewCategory returns empty)
        $requestedStoreId = $request->input('store_id') ? (int) $request->input('store_id') : null;
        if ($requestedStoreId && !$category->stores()->where('stores.id', $requestedStoreId)->exists()) {
            $this->categoryService->attachToStore($category, $requestedStoreId);
        }

        $mediaId = $request->input('image_media_id') ? (int) $request->input('image_media_id') : null;
        if ($mediaId && $this->mediaService->attachMediaToModel($category, $mediaId, 'image')) {
            // Image attached from gallery
        }

        if ($request->wantsJson()) {
            return response()->json(['id' => $category->id, 'redirect' => false]);
        }
        return redirect()->route('catalog.categories.index');
    }

    public function update(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $request->merge([
            'store_id' => $request->input('store_id') ? (int) $request->input('store_id') : null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'store_id' => 'nullable|exists:stores,id',
            'slug' => 'nullable|string|max:255',
            'enabled' => 'boolean',
            'include_in_menu' => 'boolean',
            'description_above' => 'nullable|string',
            'description_below' => 'nullable|string',
            'display_mode' => 'nullable|in:products,page,products_and_page',
            'sort_by' => 'nullable|in:position,name,price,newest',
            'meta_title' => 'nullable|string',
            'meta_description' => 'nullable|string',
            'image_media_id' => 'nullable|integer|exists:media,id',
            'remove_image' => 'boolean',
        ]);

        $category->update(['name' => $validated['name']]);

        $storeId = $request->input('store_id') ? (int) $request->input('store_id') : null;

        $rawSlug = $validated['slug'] ?? null;
        $slugToValidate = $rawSlug ? $this->categoryService->normalizeSlug($rawSlug) : $this->categoryService->normalizeSlug($category->name ?? '');

        if ($slugToValidate) {
            $checkStores = $storeId ? [$storeId] : $category->stores->pluck('id')->all();
            foreach ($checkStores as $sid) {
                if (!$this->categoryService->isSlugAvailableForStore($slugToValidate, $sid, $category->id)) {
                    if ($request->wantsJson()) {
                        return response()->json(['errors' => ['slug' => [__('catalog::catalog.slug_taken')]]], 422);
                    }
                    return redirect()->back()->withErrors(['slug' => __('catalog::catalog.slug_taken')])->withInput();
                }
            }
        }

        // 1. Scope: update pivot for the selected store (slug, meta, descriptions, etc.)
        if ($storeId) {
            $slug = $slugToValidate ?: 'category';
            $pivotData = [
                'is_active' => $request->boolean('enabled', true),
                'include_in_menu' => $request->boolean('include_in_menu', false),
                'slug' => $slug,
                'description_above' => $request->input('description_above'),
                'description_below' => $request->input('description_below'),
                'meta_title' => $request->input('meta_title'),
                'meta_description' => $request->input('meta_description'),
                'display_mode' => $validated['display_mode'] ?? 'products_and_page',
                'sort_by' => $validated['sort_by'] ?? 'position',
            ];
            $redirectInfo = null;
            if ($category->stores()->where('stores.id', $storeId)->exists()) {
                $oldSlug = $category->getSlugForStore($storeId);
                $category->stores()->updateExistingPivot($storeId, $pivotData);
                $createRedirect = (bool) $request->input('create_redirect', true);
                $redirectInfo = $this->categoryService->syncCategoryToUrlRewrite($category, $storeId, $slug, $oldSlug, $createRedirect);
            } else {
                $this->categoryService->attachToStore($category, $storeId, $pivotData);
            }
        } else {
            $redirectInfo = null;
            $slugForAll = $slugToValidate ?: 'category';
            foreach ($category->stores->pluck('id') as $sid) {
                $updates = [
                    'is_active' => $request->boolean('enabled', true),
                    'include_in_menu' => $request->boolean('include_in_menu', false),
                    'display_mode' => $validated['display_mode'] ?? 'products_and_page',
                    'sort_by' => $validated['sort_by'] ?? 'position',
                ];
                if ($request->has('slug') && $slugForAll) {
                    $updates['slug'] = $slugForAll;
                }
                if ($request->has('description_above')) {
                    $updates['description_above'] = $request->description_above;
                }
                if ($request->has('description_below')) {
                    $updates['description_below'] = $request->description_below;
                }
                if ($request->has('meta_title')) {
                    $updates['meta_title'] = $request->meta_title;
                }
                if ($request->has('meta_description')) {
                    $updates['meta_description'] = $request->meta_description;
                }
                $oldSlug = $category->getSlugForStore($sid);
                $category->stores()->updateExistingPivot($sid, $updates);
                if (isset($updates['slug'])) {
                    $createRedirect = (bool) $request->input('create_redirect', true);
                    $r = $this->categoryService->syncCategoryToUrlRewrite($category, $sid, $updates['slug'], $oldSlug, $createRedirect);
                    if ($r) {
                        $redirectInfo = $r;
                    }
                }
            }
        }

        if ($request->boolean('remove_image')) {
            $category->clearMediaCollection('image');
        } elseif ($request->hasFile('image')) {
            $category->clearMediaCollection('image');
            $category->addMediaFromRequest('image')->toMediaCollection('image');
        } elseif ($request->filled('image_media_id')) {
            $mediaId = (int) $request->input('image_media_id');
            if ($mediaId) {
                $category->clearMediaCollection('image');
                $this->mediaService->attachMediaToModel($category, $mediaId, 'image');
            }
        }

        if ($request->wantsJson()) {
            $res = ['saved' => true];
            if (!empty($redirectInfo)) {
                $res['redirect_created'] = true;
                $res['redirect_from'] = $redirectInfo['redirect_from'] ?? '';
                $res['redirect_to'] = $redirectInfo['redirect_to'] ?? '';
            }
            return response()->json($res);
        }
        return redirect()->route('catalog.categories.index');
    }

    public function destroy(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        if ($category->is_default) {
            $msg = __('catalog::catalog.cannot_delete_default');
            if ($request->wantsJson()) {
                return response()->json(['error' => $msg], 422);
            }
            return redirect()->route('catalog.categories.index')->with('error', $msg);
        }

        if ($category->parent_id === null) {
            $msg = __('catalog::catalog.cannot_delete_root');
            if ($request->wantsJson()) {
                return response()->json(['error' => $msg], 422);
            }
            return redirect()->route('catalog.categories.index')->with('error', $msg);
        }

        $productsCount = $category->products()->count();
        if ($productsCount > 0) {
            $msg = __('catalog::catalog.cannot_delete_has_products', ['count' => $productsCount]);
            if ($request->wantsJson()) {
                return response()->json(['error' => $msg], 422);
            }
            return redirect()->route('catalog.categories.index')->with('error', $msg);
        }

        $this->categoryService->delete($category);

        if ($request->wantsJson()) {
            return response()->json(['deleted' => true]);
        }
        return redirect()->route('catalog.categories.index');
    }

    public function addProduct(Request $request, Category $category): JsonResponse
    {
        $productId = $request->validate(['product_id' => 'required|exists:products,id'])['product_id'];
        $maxPos = $category->products()->max('product_category.position') ?? 0;
        $category->products()->attach($productId, ['position' => $maxPos + 1]);
        return response()->json(['added' => true]);
    }

    public function removeProduct(Request $request, Category $category, Product $product): JsonResponse
    {
        $category->products()->detach($product->id);
        return response()->json(['removed' => true]);
    }

    public function reorderProducts(Request $request, Category $category): JsonResponse
    {
        $order = $request->validate(['product_ids' => 'required|array', 'product_ids.*' => 'exists:products,id'])['product_ids'];
        foreach ($order as $i => $productId) {
            $category->products()->updateExistingPivot($productId, ['position' => $i]);
        }
        return response()->json(['reordered' => true]);
    }

    public function move(Request $request, Category $category): JsonResponse
    {
        $parentId = $request->input('parent_id');
        if ($parentId === '' || $parentId === '#' || $parentId === null) {
            $request->merge(['parent_id' => null]);
        }

        $validated = $request->validate([
            'parent_id' => 'nullable|integer|exists:categories,id',
            'position' => 'nullable|integer|min:0',
            'store_id' => 'nullable|integer|exists:stores,id',
        ]);

        $newParentId = isset($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        if ($newParentId !== null && $category->parent_id === null && Store::where('root_category_id', $category->id)->exists()) {
            return response()->json(['error' => __('catalog::catalog.cannot_move_store_root')], 422);
        }

        if ($newParentId !== null) {
            $newParent = Category::find($newParentId);
            if ($newParent) {
                $categoryRoot = $this->categoryService->getTreeRootForCategory($category);
                $parentRoot = $this->categoryService->getTreeRootForCategory($newParent);
                if ($categoryRoot && $parentRoot && $categoryRoot->id !== $parentRoot->id) {
                    return response()->json(['error' => __('catalog::catalog.cannot_move_to_different_root')], 422);
                }
                if ($this->categoryService->isDescendantOf($newParent, $category)) {
                    return response()->json(['error' => __('catalog::catalog.cannot_move_creates_cycle')], 422);
                }
            }
        }

        $this->categoryService->move($category, [
            'parent_id' => $validated['parent_id'] ?? null,
            'position' => $validated['position'] ?? null,
            'store_id' => isset($validated['store_id']) ? (int) $validated['store_id'] : null,
        ]);

        return response()->json(['moved' => true]);
    }

    public function rename(Request $request, Category $category): JsonResponse
    {
        $validated = $request->validate(['name' => 'required|string|max:255']);
        $category->update(['name' => $validated['name']]);
        return response()->json(['renamed' => true, 'name' => $category->name]);
    }

    public function exportTree(Request $request): JsonResponse
    {
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $roots = $storeId
            ? (Store::find($storeId)?->rootCategory ? collect([Store::find($storeId)->rootCategory]) : collect())
            : Category::with('children')->whereNull('parent_id')->orderBy('id')->get();
        $tree = $this->buildExportNodes($roots, $storeId);
        return response()->json($tree, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    protected function buildExportNodes($categories, ?int $storeId): array
    {
        return $categories->map(function (Category $cat) use ($storeId) {
            $children = $cat->relationLoaded('children') ? $cat->children : Category::where('parent_id', $cat->id)->get();
            $node = ['name' => $cat->name];
            if ($children->isNotEmpty()) {
                $node['children'] = $this->buildExportNodes($children, $storeId);
            } else {
                $node['children'] = [];
            }
            return $node;
        })->values()->all();
    }

    public function importTree(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'tree' => 'required|array',
            'parent_id' => 'nullable|exists:categories,id',
            'store_id' => 'nullable|exists:stores,id',
        ]);
        $parentId = $validated['parent_id'] ?? null;
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;
        $created = $this->importTreeRecursive($validated['tree'], $parentId, $storeId);
        return response()->json(['imported' => true, 'count' => $created]);
    }

    protected function importTreeRecursive(array $nodes, ?int $parentId, ?int $storeId): int
    {
        $count = 0;
        foreach ($nodes as $n) {
            $name = $n['name'] ?? 'Category';
            $category = $this->categoryService->create(['parent_id' => $parentId, 'name' => $name]);
            $storeIds = $storeId ? [$storeId] : $this->categoryService->getStoreIdsForNewCategory($parentId);
            foreach ($storeIds as $sid) {
                $this->categoryService->attachToStore($category, $sid);
            }
            $count++;
            $children = $n['children'] ?? [];
            if (!empty($children)) {
                $count += $this->importTreeRecursive($children, $category->id, $storeId);
            }
        }
        return $count;
    }

    public function duplicateWithOptions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'with_children' => 'boolean',
            'store_id' => 'nullable|exists:stores,id',
        ]);
        $src = Category::findOrFail($validated['category_id']);
        $withChildren = (bool) ($validated['with_children'] ?? false);
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;
        $newCat = $this->categoryService->duplicate($src, $withChildren);
        $storeIds = $storeId ? [$storeId] : $this->categoryService->getStoreIdsForCategoryTree($src);
        foreach ($storeIds as $sid) {
            if (!$newCat->stores()->where('stores.id', $sid)->exists()) {
                $this->categoryService->attachToStore($newCat, $sid);
            }
        }
        return response()->json(['id' => $newCat->id, 'name' => $newCat->name]);
    }
}
