<?php

namespace Modules\Catalog\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\App\Http\Requests\StoreCategoryRequest;
use Modules\Catalog\App\Http\Requests\UpdateCategoryRequest;
use Modules\Catalog\App\Http\Resources\CategoryShowResource;
use Modules\Catalog\App\Http\Resources\CategoryTreeResource;
use Modules\Catalog\App\Actions\CreateCategoryAction;
use Modules\Catalog\App\Actions\DeleteCategoryAction;
use Modules\Catalog\App\Actions\RestoreCategoryAction;
use Modules\Catalog\App\Actions\UpdateCategoryAction;
use Modules\Catalog\App\Actions\RevertCategoryAction;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Services\CategoryConfigService;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Catalog\App\Services\StorefrontCategoryQuickUpdateService;
use Modules\Catalog\App\Support\StorefrontCategoryEditor;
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

    public function index(CategoryConfigService $configService): View
    {
        $this->authorize('viewAny', Category::class);
        $defaultCategory = Category::getDefault();
        $stores = collect();
        try {
            $stores = Store::query()->with('rootCategory')->where('is_active', true)->orderBy('name')->get();
        } catch (\Throwable $e) {
            // Store module may not be installed
        }
        $categoriesConfig = $configService->getCategoriesIndexConfig($defaultCategory?->id);
        return view('catalog::categories.index', [
            'defaultCategoryId' => $defaultCategory?->id,
            'stores' => $stores,
            'categoriesConfig' => $categoriesConfig,
        ]);
    }

    public function tree(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Category::class);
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
            $roots = Category::withoutTrashed()
                ->with('children')
                ->withCount('products')
                ->whereNull('parent_id')
                ->orderBy('id')
                ->get();
        }

        foreach ($roots as $root) {
            $this->loadChildrenRecursive($root, $storeId);
        }

        $nodes = CategoryTreeResource::buildTreeNodes($roots->values(), $storeId);
        return response()->json($nodes);
    }

    protected function loadChildrenRecursive(Category $category, ?int $storeId): void
    {
        if ($storeId) {
            $children = Category::withoutTrashed()
                ->withCount('products')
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
                $q->withoutTrashed()->withCount('products')->orderBy('id');
            }]);
        }
        foreach ($category->children as $child) {
            $this->loadChildrenRecursive($child, $storeId);
        }
    }

    public function show(Request $request, Category $category): JsonResponse
    {
        $this->authorize('view', $category);
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $category->loadCount('products')->load(['customAttributes', 'stores']);

        $resource = CategoryShowResource::withStoreContext($category, $storeId);
        return response()->json($resource->toArray($request));
    }

    public function products(Request $request, Category $category): JsonResponse
    {
        $this->authorize('view', $category);
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $page = max(1, (int) $request->query('page', 1));
        $perPage = min(100, max(5, (int) $request->query('per_page', 20)));
        $search = trim((string) $request->query('search', ''));

        $query = $category->products()->orderBy('product_category.position');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', '%' . $search . '%')
                    ->orWhere('products.sku', 'like', '%' . $search . '%')
                    ->orWhere('products.type', 'like', '%' . $search . '%');
            });
        }

        $paginator = $query->paginate($perPage, ['*'], 'page', $page);

        $products = collect($paginator->items())->map(fn ($p) => (new \Modules\Catalog\App\Http\Resources\CategoryProductResource($p, $storeId))->toArray($request))->values()->all();

        return response()->json([
            'data' => $products,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function store(StoreCategoryRequest $request): JsonResponse|RedirectResponse
    {
        $this->authorize('create', Category::class);
        $category = app(CreateCategoryAction::class)->execute(array_merge(
            $request->validated(),
            [
                'store_id' => $request->input('store_id') ? (int) $request->input('store_id') : null,
                'image_media_id' => $request->input('image_media_id') ? (int) $request->input('image_media_id') : null,
            ]
        ));

        if ($request->wantsJson()) {
            session()->flash('sitemap_tip', true);
            return response()->json(['id' => $category->id, 'redirect' => false, 'sitemap_tip' => true]);
        }
        return redirect()->route('catalog.categories.index')->with('sitemap_tip', true);
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse|RedirectResponse
    {
        $this->authorize('update', $category);
        $request->merge([
            'store_id' => $request->input('store_id') ? (int) $request->input('store_id') : null,
        ]);

        try {
            $result = app(UpdateCategoryAction::class)->execute($category, $request);
        } catch (\Illuminate\Validation\ValidationException $e) {
            if ($request->wantsJson()) {
                return response()->json(['errors' => $e->errors()], 422);
            }
            return redirect()->back()->withErrors($e->errors())->withInput();
        }

        $redirectInfo = $result['redirect_info'] ?? null;
        $slugChanged = !empty($redirectInfo);

        if ($request->wantsJson()) {
            $res = ['saved' => true, 'sitemap_tip' => $slugChanged];
            if (!empty($redirectInfo)) {
                $res['redirect_created'] = true;
                $res['redirect_from'] = $redirectInfo['redirect_from'] ?? '';
                $res['redirect_to'] = $redirectInfo['redirect_to'] ?? '';
            }
            return response()->json($res);
        }
        $redirect = redirect()->route('catalog.categories.index')->with('success', __('catalog::catalog.category_updated'));
        return $slugChanged ? $redirect->with('sitemap_tip', true) : $redirect;
    }

    /**
     * Quick update category from storefront drawer (Admin / Super Admin).
     */
    public function storefrontQuickUpdate(Request $request, Category $category, StorefrontCategoryQuickUpdateService $quickUpdate): JsonResponse
    {
        $this->authorize('update', $category);
        if (! StorefrontCategoryEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            abort(404);
        }

        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255',
            'create_redirect' => 'nullable|boolean',
            'enabled' => 'nullable|boolean',
            'include_in_menu' => 'nullable|boolean',
            'h1_override' => 'nullable|string|max:255',
            'featured_snippet_paragraph' => 'nullable|string|max:2000',
            'description_above' => 'nullable|string',
            'description_below' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_robots' => 'nullable|string|max:100',
        ]);

        try {
            $result = $quickUpdate->update($category, (int) $store->id, $validated);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        }

        $redirectInfo = $result['redirect_info'] ?? null;
        $response = [
            'success' => true,
            'message' => __('catalog::catalog.category_updated'),
            'saved' => true,
        ];

        if (! empty($redirectInfo)) {
            $response['redirect_created'] = true;
            $response['redirect_from'] = $redirectInfo['redirect_from'] ?? '';
            $response['redirect_to'] = $redirectInfo['redirect_to'] ?? '';
        }

        if (array_key_exists('slug', $validated)) {
            $slug = $category->fresh()->getSlugForStore((int) $store->id);
            if ($slug) {
                $response['storefront_url'] = route('storefront.url', ['path' => $slug]);
            }
        }

        return response()->json($response);
    }

    /**
     * Update a single HTML block in category description (storefront fast edit).
     */
    public function updateContentBlock(Request $request, Category $category, \Modules\Catalog\App\Services\CategoryContentBlockService $blockService): JsonResponse
    {
        $this->authorize('update', $category);
        if (! StorefrontCategoryEditor::userCanEdit($request->user())) {
            abort(403);
        }

        $store = function_exists('currentStore') ? currentStore() : null;
        if (! $store) {
            abort(404);
        }

        $validated = $request->validate([
            'field' => 'required|string|in:description_above,description_below',
            'block_index' => 'required|integer|min:0',
            'html' => 'required|string|max:50000',
        ]);

        try {
            $result = $blockService->updateBlock(
                $category,
                (int) $store->id,
                $validated['field'],
                (int) $validated['block_index'],
                $validated['html']
            );
        } catch (\OutOfRangeException $e) {
            return response()->json([
                'success' => false,
                'message' => __('catalog::catalog.content_block_not_found'),
            ], 422);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('catalog::catalog.content_block_saved'),
            'data' => $result,
        ]);
    }

    public function destroy(Request $request, Category $category): JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $category);
        try {
            app(DeleteCategoryAction::class)->execute($category);
        } catch (\RuntimeException $e) {
            $msg = $e->getMessage();
            if ($request->wantsJson()) {
                return response()->json(['error' => $msg], 422);
            }
            return redirect()->route('catalog.categories.index')->with('error', $msg);
        }

        if ($request->wantsJson()) {
            session()->flash('sitemap_tip', true);
            return response()->json(['deleted' => true]);
        }
        return redirect()->route('catalog.categories.index')->with('sitemap_tip', true);
    }

    public function restore(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $category = Category::withTrashed()->findOrFail($id);
        $this->authorize('restore', $category);

        app(RestoreCategoryAction::class)->execute($category);

        if ($request->wantsJson()) {
            session()->flash('sitemap_tip', true);
            return response()->json(['restored' => true, 'id' => $category->id]);
        }
        return redirect()->route('catalog.categories.index')->with('sitemap_tip', true);
    }

    public function addProduct(Request $request, Category $category): JsonResponse
    {
        $this->authorize('update', $category);
        $productId = $request->validate(['product_id' => 'required|exists:products,id'])['product_id'];
        $maxPos = $category->products()->max('product_category.position') ?? 0;
        $category->products()->attach($productId, ['position' => $maxPos + 1]);
        return response()->json(['added' => true]);
    }

    public function removeProduct(Request $request, Category $category, Product $product): JsonResponse
    {
        $this->authorize('update', $category);
        $category->products()->detach($product->id);
        return response()->json(['removed' => true]);
    }

    public function reorderProducts(Request $request, Category $category): JsonResponse
    {
        $this->authorize('update', $category);
        $order = $request->validate(['product_ids' => 'required|array', 'product_ids.*' => 'exists:products,id'])['product_ids'];
        foreach ($order as $i => $productId) {
            $category->products()->updateExistingPivot($productId, ['position' => $i]);
        }
        return response()->json(['reordered' => true]);
    }

    public function redirects(Category $category): JsonResponse
    {
        $this->authorize('view', $category);
        $audits = \Modules\Catalog\App\Models\UrlRedirectAudit::where('entity_type', 'category')
            ->where('entity_id', $category->id)
            ->with(['store:id,name', 'user:id,name'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'store_name' => $a->store?->name ?? '',
                    'request_path' => $a->request_path,
                    'target_path' => $a->target_path,
                    'user_name' => $a->user?->name ?? 'System',
                    'created_at' => $a->created_at?->toIso8601String(),
                ];
            });

        return response()->json(['redirects' => $audits]);
    }

    public function revisions(Request $request, Category $category): JsonResponse
    {
        $this->authorize('view', $category);
        $perPage = min(50, max(5, (int) $request->query('per_page', 10)));
        $page = max(1, (int) $request->query('page', 1));

        $query = $category->activities()
            ->with('causer:id,name')
            ->orderByDesc('created_at');

        $total = $query->count();
        $activities = $query->skip(($page - 1) * $perPage)->take($perPage)->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'description' => $a->description,
                    'properties' => $a->properties?->toArray(),
                    'causer_name' => $a->causer?->name ?? 'System',
                    'created_at' => $a->created_at?->toIso8601String(),
                ];
            });

        return response()->json([
            'revisions' => $activities,
            'meta' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'has_more' => ($page * $perPage) < $total,
            ],
        ]);
    }

    public function revert(Category $category, int $activityId, RevertCategoryAction $action): JsonResponse
    {
        $this->authorize('update', $category);
        $result = $action->execute($category, $activityId);
        if (!($result['reverted'] ?? false)) {
            return response()->json(['reverted' => false, 'message' => $result['message'] ?? 'Cannot revert'], 422);
        }
        return response()->json(['reverted' => true]);
    }

    public function move(Request $request, Category $category): JsonResponse
    {
        $this->authorize('update', $category);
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
        $this->authorize('update', $category);
        $validated = $request->validate(['name' => 'required|string|max:255']);
        $category->update(['name' => $validated['name']]);
        return response()->json(['renamed' => true, 'name' => $category->name]);
    }

    public function exportTree(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Category::class);
        $storeId = $request->query('store_id') ? (int) $request->query('store_id') : null;
        $roots = $storeId
            ? (Store::find($storeId)?->rootCategory ? collect([Store::find($storeId)->rootCategory]) : collect())
            : Category::withoutTrashed()->with('children')->whereNull('parent_id')->orderBy('id')->get();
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

    public function importCsvPreview(Request $request): JsonResponse
    {
        $this->authorize('create', Category::class);
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:5120']);
        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return response()->json(['error' => 'Could not read file'], 422);
        }
        $headers = fgetcsv($handle);
        fclose($handle);
        if ($headers === false || empty($headers)) {
            return response()->json(['error' => 'File is empty or invalid CSV'], 422);
        }
        return response()->json(['headers' => array_map('trim', $headers)]);
    }

    public function importCsv(Request $request): JsonResponse
    {
        $this->authorize('create', Category::class);
        $mappings = $request->input('mappings');
        if (is_string($mappings)) {
            $mappings = json_decode($mappings, true) ?: [];
        }
        $request->merge(['mappings' => $mappings]);
        $validated = $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
            'mappings' => 'required|array',
            'parent_id' => 'nullable|exists:categories,id',
            'store_id' => 'nullable|exists:stores,id',
        ]);
        $parentId = isset($validated['parent_id']) ? (int) $validated['parent_id'] : null;
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;
        try {
            $result = app(\Modules\Catalog\App\Actions\ImportCategoriesCsvAction::class)->execute(
                $validated['file'],
                $validated['mappings'],
                $parentId,
                $storeId
            );
            return response()->json([
                'imported' => true,
                'created' => $result['created'],
                'errors' => $result['errors'] ?? [],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
    }

    public function importTree(Request $request): JsonResponse
    {
        $this->authorize('create', Category::class);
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
        $this->authorize('create', Category::class);
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'with_children' => 'boolean',
            'store_id' => 'nullable|exists:stores,id',
            'target_parent_id' => 'nullable|exists:categories,id',
        ]);
        $src = Category::findOrFail($validated['category_id']);
        $withChildren = (bool) ($validated['with_children'] ?? false);
        $storeId = isset($validated['store_id']) ? (int) $validated['store_id'] : null;
        $targetParentId = isset($validated['target_parent_id']) ? (int) $validated['target_parent_id'] : null;
        $newCat = $this->categoryService->duplicate($src, $withChildren, $targetParentId);
        $sourceTreeRoot = $targetParentId !== null
            ? $this->categoryService->getTreeRootForCategory(Category::find($targetParentId))
            : $this->categoryService->getTreeRootForCategory($src);
        $storeIds = $storeId ? [$storeId] : ($sourceTreeRoot ? $this->categoryService->getStoreIdsForCategoryTree($sourceTreeRoot) : []);
        foreach ($storeIds as $sid) {
            if (!$newCat->stores()->where('stores.id', $sid)->exists()) {
                $this->categoryService->attachToStore($newCat, $sid);
            }
        }
        return response()->json(['id' => $newCat->id, 'name' => $newCat->name]);
    }
}
