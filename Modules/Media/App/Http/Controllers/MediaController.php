<?php

namespace Modules\Media\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Modules\Media\App\Services\MediaService;

/**
 * MediaController - Media Library and Picker.
 *
 * @package Modules\Media\App\Http\Controllers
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

        $media = $this->mediaService->listGalleryMedia($perPage, $type, $search, $folderId, $sourceProductImages);
        $folders = $this->mediaService->getRootFolders();
        $inUseMediaIds = $this->mediaService->getInUseMediaIds();

        $productImagesCount = $this->mediaService->getProductImagesCount();

        return view('media::index', [
            'media' => $media,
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

        return response()->json([
            'success' => true,
            'media' => [
                'id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
                'url' => $media->getUrl(),
                'thumb_url' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'created_at' => $media->created_at->toIso8601String(),
            ],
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
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => __('media::media.not_found')], 404);
        }
        return response()->json(['success' => true]);
    }

    /**
     * Picker API - JSON list for modal (AJAX).
     */
    public function picker(Request $request): JsonResponse
    {
        $perPage = min((int) $request->input('per_page', 24), 48);
        $type = $request->input('type', 'image');
        $search = $request->input('search');
        $page = (int) $request->input('page', 1);
        $folderId = $request->has('folder_id') ? (int) $request->input('folder_id') : null;
        if ($folderId === 0) {
            $folderId = 0;
        }

        $paginator = $this->mediaService->listGalleryMedia($perPage, $type, $search, $folderId);
        $paginator->setCurrentPage($page);

        $items = $paginator->getCollection()->map(function ($media) {
            return [
                'id' => $media->id,
                'name' => $media->name,
                'file_name' => $media->file_name,
                'mime_type' => $media->mime_type,
                'size' => $media->size,
                'url' => $media->getUrl(),
                'thumb_url' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'created_at' => $media->created_at->toIso8601String(),
            ];
        });

        return response()->json([
            'data' => $items->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    /**
     * Attach media to model (e.g. category image). Called when user selects from picker.
     */
    public function attach(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'media_id' => 'required|integer|exists:media,id',
            'model_type' => 'required|string|in:category',
            'model_id' => 'required|integer',
            'collection' => 'nullable|string|max:50',
        ]);

        $modelType = $validated['model_type'];
        $modelId = (int) $validated['model_id'];
        $collection = $validated['collection'] ?? 'image';

        $model = match ($modelType) {
            'category' => \Modules\Catalog\App\Models\Category::find($modelId),
            default => null,
        };

        if (!$model || !($model instanceof \Spatie\MediaLibrary\HasMedia)) {
            return response()->json(['success' => false, 'message' => __('media::media.invalid_model')], 422);
        }

        if ($model->getMedia($collection)->isNotEmpty() && $model instanceof \Modules\Catalog\App\Models\Category) {
            $model->clearMediaCollection($collection);
        }

        $this->mediaService->attachMediaToModel($model, (int) $validated['media_id'], $collection);

        $media = $model->getFirstMedia($collection);

        return response()->json([
            'success' => true,
            'url' => $media?->getUrl(),
        ]);
    }

    /**
     * Bulk delete media (AJAX).
     */
    public function bulkDestroy(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        if (!is_array($ids)) {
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
        if (!$ok) {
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
        if (!$ok) {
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
        if (!$ok) {
            return response()->json(['success' => false, 'message' => __('media::media.not_found')], 404);
        }
        return response()->json(['success' => true]);
    }
}
