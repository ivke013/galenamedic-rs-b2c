<?php

namespace Modules\Catalog\App\Actions;

use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Services\CategoryService;
use Modules\Media\App\Services\MediaService;

class CreateCategoryAction
{
    public function __construct(
        protected CategoryService $categoryService,
        protected MediaService $mediaService
    ) {}

    public function execute(array $data): Category
    {
        $category = $this->categoryService->create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
        ]);

        $storeIds = $this->categoryService->getStoreIdsForNewCategory($category->parent_id);
        foreach ($storeIds as $sid) {
            $this->categoryService->attachToStore($category, $sid);
        }

        $requestedStoreId = $data['store_id'] ?? null;
        if ($requestedStoreId && !$category->stores()->where('stores.id', $requestedStoreId)->exists()) {
            $this->categoryService->attachToStore($category, (int) $requestedStoreId);
        }

        $mediaId = $data['image_media_id'] ?? null;
        if ($mediaId && $this->mediaService->attachMediaToModel($category, (int) $mediaId, 'image')) {
            // Image attached from gallery
        }

        return $category;
    }
}
