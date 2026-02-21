<?php

namespace Modules\Catalog\App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Modules\Catalog\App\Models\Category;

/**
 * API Resource for jsTree category node format.
 *
 * @mixin Category
 */
class CategoryTreeResource extends JsonResource
{
    public static function buildTreeNodes($categories, ?int $storeId, bool $isRoot = true, ?int $rootId = null): array
    {
        return collect($categories)->map(function (Category $cat) use ($storeId, $isRoot, $rootId) {
            return self::node($cat, $storeId, $isRoot, $rootId);
        })->values()->all();
    }

    public static function node(Category $category, ?int $storeId, bool $isRoot = true, ?int $rootId = null): array
    {
        $currentRootId = $isRoot ? $category->id : $rootId;
        $hasChildren = $category->relationLoaded('children') && $category->children->isNotEmpty();
        $nodeType = $isRoot ? 'root' : ($hasChildren ? 'folder' : 'default');
        $count = (int) ($category->products_count ?? 0);

        return [
            'id' => (string) $category->id,
            'text' => $category->name . ' (' . $count . ')',
            'type' => $nodeType,
            'state' => ['opened' => $isRoot],
            'li_attr' => [
                'data-type' => $nodeType,
                'data-root-id' => (string) $currentRootId,
                'data-is-default' => $category->is_default ? '1' : '0',
                'data-parent-id' => (string) ($category->parent_id ?? ''),
            ],
            'children' => $hasChildren
                ? self::buildTreeNodes($category->children, $storeId, false, $currentRootId)
                : [],
        ];
    }

    public function toArray(Request $request): array
    {
        return self::node($this->resource, null, $this->resource->parent_id === null);
    }
}
