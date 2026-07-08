<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View as ViewFacade;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\UpdateMenuRequest;
use Modules\Cms\App\Models\Menu;
use Modules\Cms\App\Models\MenuItem;
use Modules\Cms\App\Services\MenuService;
use Modules\Store\App\Models\Store;

class MenuController extends Controller
{
    public function __construct(
        protected MenuService $menuService
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Menu::class);
        $menus = Menu::query()->with('store')->orderBy('location')->get();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.menus.index', ['menus' => $menus, 'stores' => $stores]);
    }

    public function create(): View
    {
        $this->authorize('create', Menu::class);
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();

        return view('cms::admin.menus.create', ['stores' => $stores]);
    }

    public function store(\Modules\Cms\App\Http\Requests\StoreMenuRequest $request): RedirectResponse
    {
        Menu::create($request->validated());

        return redirect()->route('cms.admin.menus.index')
            ->with('success', __('cms::cms.menu_created'));
    }

    public function edit(Request $request, Menu $menu): Response|RedirectResponse
    {
        $this->authorize('update', $menu);

        if ($request->has('move') && $request->has('dir')) {
            $this->reorderItem($menu, (int) $request->move, $request->dir);

            return redirect()->route('cms.admin.menus.edit', ['menu' => $menu]);
        }

        // Lightweight initial load; editor data loads via AJAX
        $menusForDropdown = Menu::query()->orderBy('location')->get(['id', 'name', 'location']);
        $data = [
            'menu' => $menu,
            'menusForDropdown' => $menusForDropdown,
        ];

        return response()
            ->view('cms::admin.menus.edit', $data)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    public function editData(Menu $menu): \Illuminate\Http\JsonResponse
    {
        $this->authorize('update', $menu);

        $allItems = $menu->items()->with('children')->orderBy('sort_order')->get();
        $cmsPages = \Modules\Cms\App\Models\Page::query()->orderBy('title')->get(['id', 'title']);
        $categoryTree = collect();
        if (class_exists(\Modules\Catalog\App\Models\Category::class)) {
            $all = \Modules\Catalog\App\Models\Category::query()
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id'])
                ->keyBy('id');
            $categoryTree = $this->buildCategoryTree($all->keyBy('id'), null);
        }
        $itemsNested = $this->menuService->buildNestedTree($allItems->keyBy('id'));

        $pageIdsInMenu = $allItems->filter(fn ($i) => $i->type === 'cms_page' && $i->entity_id)->pluck('entity_id')->unique()->values()->all();
        $categoryIdsInMenu = $allItems->filter(fn ($i) => $i->type === 'category' && $i->entity_id)->pluck('entity_id')->unique()->values()->all();

        $itemsHtml = ViewFacade::make('cms::admin.menus._sortable-list-items', [
            'items' => $itemsNested,
            'cmsPages' => $cmsPages,
            'categoryTree' => $categoryTree,
        ])->render();

        $pagesHtml = ViewFacade::make('cms::admin.menus._pages-list-items', [
            'cmsPages' => $cmsPages,
            'pageIdsInMenu' => $pageIdsInMenu,
        ])->render();

        $categoriesHtml = ViewFacade::make('cms::admin.menus._category-tree-list', [
            'categoryTree' => $categoryTree,
            'categoryIdsInMenu' => $categoryIdsInMenu,
        ])->render();

        return response()->json([
            'itemsHtml' => $itemsHtml,
            'pagesHtml' => $pagesHtml,
            'categoriesHtml' => $categoriesHtml,
        ]);
    }

    public function addItem(Request $request, Menu $menu): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $this->authorize('update', $menu);
        $request->validate([
            'type' => 'required|in:custom,cms_page,category,product,group_title',
            'label' => 'nullable|string|max:255',
            'url' => 'nullable|string|max:500',
            'parent_id' => 'nullable|integer',
        ]);
        $type = $request->input('type', 'custom');
        $label = $request->input('label', '');
        $url = $request->input('url', '');
        $parentId = $request->filled('parent_id') ? (int) $request->parent_id : null;
        $entityId = $request->filled('entity_id') ? (int) $request->entity_id : null;
        $maxOrder = $menu->items()->max('sort_order') ?? -1;
        $sortOrder = $maxOrder + 1;
        if ($type === 'cms_page' && $entityId) {
            $page = \Modules\Cms\App\Models\Page::find($entityId);
            $label = $page ? $page->title : $label;
        }
        if ($type === 'category' && $entityId) {
            $cat = \Modules\Catalog\App\Models\Category::find($entityId);
            $label = $cat ? $cat->name : $label;
        }
        if (empty($label)) {
            $label = 'Item';
        }
        $item = MenuItem::create([
            'cms_menu_id' => $menu->id,
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'label' => $label,
            'type' => $type,
            'url' => $url ?: null,
            'entity_id' => $entityId,
            'entity_type' => in_array($type, ['cms_page', 'category', 'product']) ? $type : null,
        ]);
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => __('cms::cms.menu_updated'),
                'item' => [
                    'id' => $item->id,
                    'label' => $item->label,
                    'type' => $item->type,
                    'url' => $item->url,
                    'entity_id' => $item->entity_id,
                    'entity_type' => $item->entity_type,
                    'parent_id' => $item->parent_id,
                ],
            ]);
        }

        return redirect()->route('cms.admin.menus.edit', ['menu' => $menu]);
    }

    public function update(UpdateMenuRequest $request, Menu $menu): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $menu->update($request->only(['store_id', 'location', 'name', 'is_active']));
        $items = $request->input('items', []);
        if (empty($items) && $request->filled('items_json')) {
            $decoded = json_decode($request->items_json, true);
            $items = is_array($decoded) ? $decoded : [];
        }
        if ($request->has('items') || $request->filled('items_json')) {
            $this->menuService->updateMenuItems($menu->id, $items);
        }
        $storeId = $menu->store_id;
        $location = $menu->location;
        $forget = function (string $prefix) use ($storeId) {
            if ($storeId) {
                Cache::forget($prefix.$storeId);
            } else {
                Store::query()->pluck('id')->each(fn ($id) => Cache::forget($prefix.$id));
            }
        };
        if ($location === 'main-menu') {
            $forget('main_menu_main-menu_');
        }
        if ($location === 'second-menu') {
            $forget('second_menu_second-menu_');
        }
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('cms::cms.menu_updated')]);
        }

        return redirect()->route('cms.admin.menus.edit', ['menu' => $menu, 'saved' => 1]);
    }

    public function destroy(Request $request, Menu $menu): \Illuminate\Http\JsonResponse|RedirectResponse
    {
        $this->authorize('delete', $menu);
        $storeId = $menu->store_id;
        $location = $menu->location;
        $menu->items()->delete();
        $menu->delete();
        $forget = function (string $prefix) use ($storeId) {
            if ($storeId) {
                Cache::forget($prefix.$storeId);
            } else {
                Store::query()->pluck('id')->each(fn ($id) => Cache::forget($prefix.$id));
            }
        };
        if ($location === 'main-menu') {
            $forget('main_menu_main-menu_');
        }
        if ($location === 'second-menu') {
            $forget('second_menu_second-menu_');
        }
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => __('cms::cms.menu_deleted'), 'redirect' => route('cms.admin.menus.index')]);
        }

        return redirect()->route('cms.admin.menus.index')
            ->with('success', __('cms::cms.menu_deleted'));
    }

    protected function buildCategoryTree(Collection $all, ?int $parentId): Collection
    {
        return $all
            ->filter(fn ($c) => $c->parent_id == $parentId)
            ->values()
            ->map(function ($cat) use ($all) {
                $cat->setRelation('children', $this->buildCategoryTree($all, $cat->id));

                return $cat;
            });
    }

    protected function flattenItems(Collection $tree, int $depth = 0): Collection
    {
        $flat = collect();
        foreach ($tree as $item) {
            $item->depth = $depth;
            $flat->push($item);
            if (isset($item->children) && $item->children->isNotEmpty()) {
                $flat = $flat->merge($this->flattenItems($item->children, $depth + 1));
            }
        }

        return $flat;
    }

    protected function reorderItem(Menu $menu, int $itemId, string $dir): void
    {
        $item = $menu->items()->find($itemId);
        if (! $item) {
            return;
        }
        $siblings = $menu->items()->where('parent_id', $item->parent_id)->orderBy('sort_order')->get();
        $idx = $siblings->search(fn ($s) => (int) $s->id === $itemId);
        if ($idx === false) {
            return;
        }
        if ($dir === 'up' && $idx > 0) {
            $swap = $siblings[$idx - 1];
            $menu->items()->where('id', $item->id)->update(['sort_order' => $swap->sort_order]);
            $menu->items()->where('id', $swap->id)->update(['sort_order' => $item->sort_order]);
        } elseif ($dir === 'down' && $idx < $siblings->count() - 1) {
            $swap = $siblings[$idx + 1];
            $menu->items()->where('id', $item->id)->update(['sort_order' => $swap->sort_order]);
            $menu->items()->where('id', $swap->id)->update(['sort_order' => $item->sort_order]);
        }
    }
}
