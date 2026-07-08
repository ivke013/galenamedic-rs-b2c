<?php

namespace Modules\Media\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\Catalog\App\Services\ProductDescriptionHtmlUrlService;
use Modules\Media\App\Services\MediaService;

/**
 * MediaController - Media Library and Picker.
 */
class MediaController extends Controller
{
    public function __construct(
        protected MediaService $mediaService
    ) {}

    /**
     * Media Library index (grid/list, folders, bulk).
     */
    public function index(Request $request): View
    {
        $perPage = (int) $request->input('per_page', 24);
        $perPage = in_array($perPage, [24, 48, 96], true) ? $perPage : 24;
        $type = $request->input('type', 'image');
        $search = $request->input('search');
        $sourceProductImages = $request->input('source') === 'products';
        $folderId = $request->has('folder_id') ? (int) $request->input('folder_id') : null;
        if ($folderId === 0) {
            $folderId = 0; // root = no folder
        }

        // When Brendovi folder is selected, show Brand logo media (attached to Brand model)
        $brendoviFolder = $folderId > 0 ? \Modules\Media\App\Models\MediaFolder::find($folderId) : null;
        $isBrendoviFolder = $brendoviFolder?->name === 'Brendovi' && ! $sourceProductImages;

        if ($isBrendoviFolder) {
            $media = $this->mediaService->listBrandLogoMedia($perPage, $type, $search);
        } else {
            $media = $this->mediaService->listGalleryMedia($perPage, $type, $search, $folderId, $sourceProductImages);
        }

        $folders = $this->mediaService->getRootFolders();
        $brandLogoCount = $this->mediaService->getBrandLogoCount();
        $inUseMediaIds = $this->mediaService->getInUseMediaIds();

        $productImagesCount = $this->mediaService->getProductImagesCount();

        return view('media::index', [
            'media' => $media,
            'brand_logo_count' => $brandLogoCount,
            'type' => $type,
            'search' => $search,
            'per_page' => $perPage,
            'folder_id' => $folderId,
            'source_product_images' => $sourceProductImages,
            'folders' => $folders,
            'in_use_media_ids' => $inUseMediaIds,
            'product_images_count' => $productImagesCount,
        ]);
    }

    /**
     * Upload file (AJAX).
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|image|max:10240',
            'collection' => 'nullable|string|max:50',
            'folder_id' => 'nullable|integer|exists:media_folders,id',
        ]);

        $file = $request->file('file');
        $collection = $request->input('collection');
        $folderId = $request->input('folder_id') ? (int) $request->input('folder_id') : null;

        $media = $this->mediaService->uploadToGallery($file, $collection, $folderId);

        $absoluteUrl = $media->getUrl();
        $relativeUrl = ProductDescriptionHtmlUrlService::toStorageRelativeUrl($absoluteUrl) ?? $absoluteUrl;

        return response()->json([
            'success' => true,
            'media' => [
                'id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
                'url' => $absoluteUrl,
                'relative_url' => $relativeUrl,
                'thumb_url' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $absoluteUrl,
                'created_at' => $media->created_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * Show single media metadata (AJAX) - for picker info panel.
     */
    public function show(int $id): JsonResponse
    {
        $media = $this->mediaService->getMedia($id);
        if (! $media) {
            return response()->json(['error' => __('media::media.not_found')], 404);
        }
        $custom = $media->custom_properties ?? [];

        return response()->json([
            'id' => $media->id,
            'name' => $media->name,
            'file_name' => $media->file_name,
            'url' => $media->getUrl(),
            'thumb_url' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
            'alt' => $custom['alt'] ?? null,
            'title' => $custom['title'] ?? null,
            'description' => $custom['description'] ?? null,
            'size' => $media->size,
            'created_at' => $media->created_at?->toIso8601String(),
        ]);
    }

    /**
     * Delete media (AJAX).
     */
    public function destroy(int $id): JsonResponse
    {
        if ($this->mediaService->isMediaInUse($id)) {
            return response()->json(['success' => false, 'message' => __('media::media.in_use_cannot_delete')], 422);
        }
        $deleted = $this->mediaService->delete($id);
        if (! $deleted) {
            return response()->json(['success' => false, 'message' => __('media::media.not_found')], 404);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Picker API - JSON list for modal (AJAX).
     */
    public function picker(Request $request): JsonResponse
    {
        try {
            return $this->pickerResponse($request);
        } catch (\Throwable $e) {
            \Log::error('Media picker error: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json(['error' => $e->getMessage(), 'data' => []], 500);
        }
    }

    protected function pickerResponse(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 24), 48);
        $type = $request->input('type', 'image');
        $search = $request->input('search');
        $page = (int) $request->input('page', 1);
        $folderId = $request->has('folder_id') ? (int) $request->input('folder_id') : null;
        if ($folderId === 0) {
            $folderId = 0;
        }

        $sourceProductImages = $request->input('source') === 'products';

        // When Brendovi folder is selected, show Brand logo media (same as Media index)
        $brendoviFolder = $folderId > 0 ? \Modules\Media\App\Models\MediaFolder::find($folderId) : null;
        $isBrendoviFolder = $brendoviFolder?->name === 'Brendovi' && ! $sourceProductImages;

        if ($isBrendoviFolder) {
            $paginator = $this->mediaService->listBrandLogoMedia($perPage, $type, $search, $page);
        } else {
            $paginator = $this->mediaService->listGalleryMedia($perPage, $type, $search, $folderId, $sourceProductImages, $page);
            // When gallery empty and viewing All/Uncategorized, fallback to product images (same as products/category)
            if ($paginator->total() === 0 && ($folderId === null || $folderId === 0) && ! $sourceProductImages) {
                $paginator = $this->mediaService->listProductImages($perPage, $type, $search, $page);
            }
        }

        $items = $paginator->getCollection()->map(function ($media) {
            $url = $media->getUrl();
            $thumbUrl = $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $url;
            $path = method_exists($media, 'getPathRelativeToRoot') ? $media->getPathRelativeToRoot() : '';
            if ($path !== '' && str_starts_with($path, 'media/brendovi/')) {
                $thumbUrl = $url;
            }
            $custom = $media->custom_properties ?? [];

            return [
                'id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
                'url' => $url ? (\Illuminate\Support\Str::startsWith($url, ['http://', 'https://']) ? $url : url($url)) : '',
                'thumb_url' => $thumbUrl ? (\Illuminate\Support\Str::startsWith($thumbUrl, ['http://', 'https://']) ? $thumbUrl : url($thumbUrl)) : '',
                'created_at' => $media->created_at->toIso8601String(),
                'alt' => $custom['alt'] ?? '',
                'title' => $custom['title'] ?? '',
                'description' => $custom['description'] ?? '',
            ];
        });

        $folders = $this->mediaService->getFolderTreeForPicker();

        return response()->json([
            'data' => $items->values(),
            'folders' => $folders,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate');
    }

    /**
     * Attach media to model (e.g. category image). Called when user selects from picker.
     */
    public function attach(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'media_id' => 'required|integer|exists:media,id',
            'model_type' => 'required|string|in:category,brand,product,product_variant',
            'model_id' => 'required|integer',
            'collection' => 'nullable|string|max:50',
        ]);

        $modelType = $validated['model_type'];
        $modelId = (int) $validated['model_id'];
        $collection = $validated['collection'] ?? ($modelType === 'product_variant' ? 'images' : 'image');

        $model = match ($modelType) {
            'category' => \Modules\Catalog\App\Models\Category::find($modelId),
            'brand' => \Modules\Catalog\App\Models\Brand::find($modelId),
            'product' => \Modules\Catalog\App\Models\Product::find($modelId),
            'product_variant' => \Modules\Catalog\App\Models\ProductVariant::find($modelId),
            default => null,
        };

        if (! $model || ! ($model instanceof \Spatie\MediaLibrary\HasMedia)) {
            return response()->json(['success' => false, 'message' => __('media::media.invalid_model')], 422);
        }

        if ($model->getMedia($collection)->isNotEmpty()) {
            if ($model instanceof \Modules\Catalog\App\Models\Category
                || $model instanceof \Modules\Catalog\App\Models\Brand
                || $model instanceof \Modules\Catalog\App\Models\ProductVariant) {
                $model->clearMediaCollection($collection);
            }
        }

        $this->mediaService->attachMediaToModel($model, (int) $validated['media_id'], $collection);

        $media = $model->getFirstMedia($collection);

        return response()->json([
            'success' => true,
            'url' => $media?->getUrl(),
        ]);
    }

    /**
     * Bulk attach media to product (for product images collection).
     */
    public function attachBulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'media_ids' => 'required|array',
            'media_ids.*' => 'integer|exists:media,id',
            'model_type' => 'required|string|in:product',
            'model_id' => 'required|integer',
            'collection' => 'nullable|string|max:50',
        ]);

        $model = \Modules\Catalog\App\Models\Product::find($validated['model_id']);
        if (! $model || ! ($model instanceof \Spatie\MediaLibrary\HasMedia)) {
            return response()->json(['success' => false, 'message' => __('media::media.invalid_model')], 422);
        }

        $collection = $validated['collection'] ?? 'images';
        $attached = 0;
        foreach ($validated['media_ids'] as $mediaId) {
            if ($this->mediaService->attachMediaToModel($model, (int) $mediaId, $collection)) {
                $attached++;
            }
        }

        return response()->json([
            'success' => true,
            'attached' => $attached,
            'urls' => $model->getMedia($collection)->map(fn ($m) => $m->getUrl())->toArray(),
        ]);
    }

    /**
     * Bulk delete media (AJAX).
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        if (! is_array($ids)) {
            $ids = [];
        }
        $ids = array_map('intval', array_filter($ids));
        $result = $this->mediaService->bulkDelete($ids);

        return response()->json(['success' => true, 'deleted' => $result['deleted'], 'skipped' => $result['skipped']]);
    }

    /**
     * Move media to folder (AJAX).
     */
    public function moveToFolder(Request $request): JsonResponse
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:media,id',
            'folder_id' => 'nullable|integer|exists:media_folders,id',
        ]);
        $folderId = $request->input('folder_id') ? (int) $request->input('folder_id') : null;
        $count = $this->mediaService->moveToFolder($request->input('ids'), $folderId);

        return response()->json(['success' => true, 'moved' => $count]);
    }

    /**
     * Update media metadata (name, alt, title, description) (AJAX).
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'name' => 'nullable|string|max:255',
            'file_name' => 'nullable|string|max:255|regex:/^[a-zA-Z0-9._\-]+$/',
            'alt' => 'nullable|string|max:255',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
        ]);
        $ok = $this->mediaService->updateMetadata($id, $request->only(['name', 'file_name', 'alt', 'title', 'description']));
        if (! $ok) {
            return response()->json(['success' => false, 'message' => __('media::media.not_found')], 404);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Create folder (AJAX).
     */
    public function storeFolder(Request $request): JsonResponse
    {
        $pid = $request->input('parent_id');
        $request->merge(['parent_id' => $pid && $pid !== '' ? (int) $pid : null]);

        $request->validate([
            'name' => 'required|string|max:100',
            'parent_id' => 'nullable|integer|exists:media_folders,id',
        ]);
        $folder = \Modules\Media\App\Models\MediaFolder::create([
            'name' => $request->input('name'),
            'parent_id' => $request->input('parent_id'),
        ]);

        return response()->json(['success' => true, 'folder' => ['id' => $folder->id, 'name' => $folder->name, 'parent_id' => $folder->parent_id]]);
    }

    /**
     * Update folder (AJAX).
     */
    public function updateFolder(Request $request, int $id): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100']);
        $ok = $this->mediaService->updateFolder($id, $request->input('name'));
        if (! $ok) {
            return response()->json(['success' => false, 'message' => __('media::media.not_found')], 404);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Delete folder (AJAX).
     */
    public function destroyFolder(int $id): JsonResponse
    {
        if ($this->mediaService->folderHasMedia($id)) {
            return response()->json(['success' => false, 'message' => __('media::media.folder_has_media_cannot_delete')], 422);
        }
        $ok = $this->mediaService->deleteFolder($id);
        if (! $ok) {
            return response()->json(['success' => false, 'message' => __('media::media.not_found')], 404);
        }

        return response()->json(['success' => true]);
    }
}
