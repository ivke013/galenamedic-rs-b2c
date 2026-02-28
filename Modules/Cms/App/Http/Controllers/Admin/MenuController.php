<?php

namespace Modules\Cms\App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Cms\App\Http\Requests\UpdateMenuRequest;
use Modules\Cms\App\Models\Menu;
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

    public function edit(Menu $menu): View
    {
        $this->authorize('update', $menu);
        $menu->load(['items' => fn ($q) => $q->whereNull('parent_id')->orderBy('sort_order')]);
        $allItems = $menu->items()->with('children')->orderBy('sort_order')->get();
        $stores = Store::query()->where('is_active', true)->orderBy('name')->get();
        $cmsPages = \Modules\Cms\App\Models\Page::query()->where('status', 'published')->orderBy('title')->get();
        $categoryTree = collect();
        if (class_exists(\Modules\Catalog\App\Models\Category::class)) {
            $all = \Modules\Catalog\App\Models\Category::query()
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id'])
                ->keyBy('id');
            $categoryTree = $this->buildCategoryTree($all->keyBy('id'), null);
        }
        return view('cms::admin.menus.edit', [
            'menu' => $menu,
            'stores' => $stores,
            'cmsPages' => $cmsPages,
            'categoryTree' => $categoryTree,
            'items' => $this->menuService->buildNestedTree($allItems->keyBy('id')),
        ]);
    }

    public function update(UpdateMenuRequest $request, Menu $menu): RedirectResponse
    {
        $menu->update($request->only(['store_id', 'location', 'name', 'is_active']));
        if ($request->has('items') && is_array($request->items)) {
            $this->menuService->updateMenuItems($menu->id, $request->items);
        }
        return redirect()->route('cms.admin.menus.edit', $menu)
            ->with('success', __('cms::cms.menu_updated'));
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $this->authorize('delete', $menu);
        $menu->items()->delete();
        $menu->delete();
        return redirect()->route('cms.admin.menus.index')
            ->with('success', __('cms::cms.menu_deleted'));
    }

    protected function buildCategoryTree(\Illuminate\Support\Collection $all, ?int $parentId): \Illuminate\Support\Collection
    {
        return $all
            ->filter(fn ($c) => $c->parent_id == $parentId)
            ->values()
            ->map(function ($cat) use ($all) {
                $cat->setRelation('children', $this->buildCategoryTree($all, $cat->id));
                return $cat;
            });
    }
}
