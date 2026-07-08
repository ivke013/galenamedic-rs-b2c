<?php

namespace Modules\Cms\App\Services;

use Illuminate\Support\Collection;
use Modules\Cms\App\Models\Menu;
use Modules\Cms\App\Models\MenuItem;

class MenuService
{
    public function getMenuByLocation(string $location, ?int $storeId = null): ?Menu
    {
        $query = Menu::query()
            ->where('location', $location)
            ->where('is_active', true)
            ->with(['items' => fn ($q) => $q->orderBy('sort_order')]);

        if ($storeId !== null) {
            $menu = $query->where(function ($q) use ($storeId) {
                $q->where('store_id', $storeId)->orWhereNull('store_id');
            })->orderByRaw('store_id IS NOT NULL DESC')->first();
        } else {
            $menu = $query->whereNull('store_id')->first();
        }

        if ($menu) {
            $menu->setRelation('items', $this->buildNestedTree($menu->items->keyBy('id')));
        }

        return $menu;
    }

    public function buildNestedTree(Collection $items, ?int $parentId = null): Collection
    {
        return $items
            ->filter(fn ($item) => $item->parent_id == $parentId)
            ->values()
            ->map(function ($item) use ($items) {
                $item->setRelation('children', $this->buildNestedTree($items, $item->id));

                return $item;
            });
    }

    public function resolveItemUrl(MenuItem $item): ?string
    {
        switch ($item->type) {
            case MenuItem::TYPE_CUSTOM:
                return $item->url ?: '#';
            case MenuItem::TYPE_CMS_PAGE:
                if ($item->entity_id && $item->entity_type === 'cms_page') {
                    $page = \Modules\Cms\App\Models\Page::find($item->entity_id);

                    return $page ? '/'.trim($page->slug, '/') : '#';
                }

                return $item->url ?: '#';
            case MenuItem::TYPE_CATEGORY:
                if ($item->entity_id && class_exists(\Modules\Catalog\App\Services\UrlRewriteService::class)) {
                    $urlService = app(\Modules\Catalog\App\Services\UrlRewriteService::class);
                    $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
                    if ($storeId) {
                        $path = $urlService->getPathForEntity(
                            \Modules\Catalog\App\Models\UrlRewrite::ENTITY_CATEGORY,
                            (int) $item->entity_id,
                            $storeId
                        );

                        return $path ? '/'.$path : ($item->url ?: '#');
                    }
                }

                return $item->url ?: '#';
            case MenuItem::TYPE_GROUP_TITLE:
                return '#';
            case MenuItem::TYPE_PRODUCT:
                if ($item->entity_id && class_exists(\Modules\Catalog\App\Models\Product::class)) {
                    $product = \Modules\Catalog\App\Models\Product::find($item->entity_id);
                    if ($product) {
                        $storeId = function_exists('currentStore') ? (currentStore()?->id ?? null) : null;
                        $path = $product->getStorefrontPath($storeId);

                        return $path ? '/'.$path : ($item->url ?: '#');
                    }
                }

                return $item->url ?: '#';
            default:
                return $item->url ?: '#';
        }
    }

    public function updateMenuItems(int $menuId, array $items): void
    {
        $menu = Menu::findOrFail($menuId);
        $existingIds = $menu->items()->pluck('id')->all();
        $createdIds = [];

        foreach ($items as $order => $itemData) {
            $parentId = $itemData['parent_id'] ?? null;
            if (isset($itemData['parent_index']) && $itemData['parent_index'] !== '' && $itemData['parent_index'] !== null) {
                $parentIndex = (int) $itemData['parent_index'];
                $parentId = $createdIds[$parentIndex] ?? null;
            }
            $parentId = $parentId !== null && $parentId !== '' ? (int) $parentId : null;

            $id = $itemData['id'] ?? null;
            if ($id && in_array((int) $id, $existingIds, true)) {
                $menu->items()->where('id', $id)->update([
                    'sort_order' => $order,
                    'parent_id' => $parentId,
                    'label' => $itemData['label'] ?? '',
                    'type' => $itemData['type'] ?? MenuItem::TYPE_CUSTOM,
                    'url' => $itemData['url'] ?? null,
                    'entity_id' => $itemData['entity_id'] ?? null,
                    'entity_type' => $itemData['entity_type'] ?? null,
                    'open_in_new_tab' => (bool) ($itemData['open_in_new_tab'] ?? false),
                    'icon_class' => $itemData['icon_class'] ?? null,
                    'dont_link' => (bool) ($itemData['dont_link'] ?? false),
                    'dont_show_link' => (bool) ($itemData['dont_show_link'] ?? false),
                    'dont_show_link_mobile' => (bool) ($itemData['dont_show_link_mobile'] ?? false),
                    'menu_type' => $itemData['menu_type'] ?? 'narrow',
                    'popup_position' => $itemData['popup_position'] ?? null,
                    'popup_columns' => isset($itemData['popup_columns']) && $itemData['popup_columns'] !== '' ? (int) $itemData['popup_columns'] : null,
                    'popup_max_width' => $itemData['popup_max_width'] ?? null,
                    'background_image' => $itemData['background_image'] ?? null,
                    'css_class' => $itemData['css_class'] ?? null,
                    'html_id' => $itemData['html_id'] ?? null,
                    'title_attr' => $itemData['title_attr'] ?? null,
                    'description' => $itemData['description'] ?? null,
                    'tip_label' => $itemData['tip_label'] ?? null,
                    'tip_text_color' => $itemData['tip_text_color'] ?? null,
                    'tip_bg_color' => $itemData['tip_bg_color'] ?? null,
                ]);
                $createdIds[$order] = (int) $id;
            } else {
                $newItem = MenuItem::create([
                    'cms_menu_id' => $menuId,
                    'parent_id' => $parentId,
                    'sort_order' => $order,
                    'label' => $itemData['label'] ?? 'Item',
                    'type' => $itemData['type'] ?? MenuItem::TYPE_CUSTOM,
                    'url' => $itemData['url'] ?? null,
                    'entity_id' => $itemData['entity_id'] ?? null,
                    'entity_type' => $itemData['entity_type'] ?? null,
                    'open_in_new_tab' => (bool) ($itemData['open_in_new_tab'] ?? false),
                    'icon_class' => $itemData['icon_class'] ?? null,
                    'dont_link' => (bool) ($itemData['dont_link'] ?? false),
                    'dont_show_link' => (bool) ($itemData['dont_show_link'] ?? false),
                    'dont_show_link_mobile' => (bool) ($itemData['dont_show_link_mobile'] ?? false),
                    'menu_type' => $itemData['menu_type'] ?? 'narrow',
                    'popup_position' => $itemData['popup_position'] ?? null,
                    'popup_columns' => isset($itemData['popup_columns']) && $itemData['popup_columns'] !== '' ? (int) $itemData['popup_columns'] : null,
                    'popup_max_width' => $itemData['popup_max_width'] ?? null,
                    'background_image' => $itemData['background_image'] ?? null,
                    'css_class' => $itemData['css_class'] ?? null,
                    'html_id' => $itemData['html_id'] ?? null,
                    'title_attr' => $itemData['title_attr'] ?? null,
                    'description' => $itemData['description'] ?? null,
                    'tip_label' => $itemData['tip_label'] ?? null,
                    'tip_text_color' => $itemData['tip_text_color'] ?? null,
                    'tip_bg_color' => $itemData['tip_bg_color'] ?? null,
                ]);
                $createdIds[$order] = $newItem->id;
            }
        }

        $keepIds = collect($items)->pluck('id')->filter()->map(fn ($v) => (int) $v)->merge(array_values($createdIds))->unique()->values()->all();
        $menu->items()->when(count($keepIds) > 0, fn ($q) => $q->whereNotIn('id', $keepIds))->delete();
    }
}
