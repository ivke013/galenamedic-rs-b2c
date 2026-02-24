<?php

namespace Modules\Media\App\Services;

use App\Activity\LogNames;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Modules\Media\App\Models\MediaFolder;
use Modules\Media\App\Models\MediaItem;
use Modules\Catalog\App\Models\Product;

/**
 * MediaService - Media operations (upload, list, delete, attach).
 * Integrates with Spatie Media Library. Supports gallery picker and attach to entities.
 *
 * @package Modules\Media\App\Services
 */
class MediaService
{
    public const COLLECTION_GALLERY = 'gallery';

    /**
     * Upload file to gallery (creates MediaItem + media).
     */
    public function uploadToGallery(UploadedFile $file, ?string $collection = null, ?int $folderId = null): Media
    {
        $collection = $collection ?? self::COLLECTION_GALLERY;

        $item = MediaItem::create(['folder_id' => $folderId]);
        $media = $item->addMedia($file)
            ->usingFileName($this->generateSeoFilename($file))
            ->toMediaCollection($collection);

        activity(LogNames::MEDIA)
            ->performedOn($item)
            ->causedBy(auth()->user())
            ->withProperties(['action' => 'upload', 'file_name' => $media->file_name, 'media_id' => $media->id])
            ->log('media.uploaded');

        return $media;
    }

    /**
     * List gallery media (from MediaItem models) with pagination.
     * When $sourceProductImages = true, lists Product images instead.
     *
     * @param int|null $folderId null = all, 0 = root (no folder)
     * @param bool $sourceProductImages when true, show Product images (from proizvodi folder)
     * @param int|null $page current page (uses request when null)
     */
    public function listGalleryMedia(int $perPage = 24, string $type = 'image', ?string $search = null, ?int $folderId = null, bool $sourceProductImages = false, ?int $page = null): LengthAwarePaginator
    {
        if ($sourceProductImages) {
            return $this->listProductImages($perPage, $type, $search, $page);
        }

        $query = Media::query()
            ->where('model_type', MediaItem::class)
            ->where('collection_name', self::COLLECTION_GALLERY);

        if ($folderId !== null) {
            $itemIds = MediaItem::when($folderId === 0, fn ($q) => $q->whereNull('folder_id'), fn ($q) => $q->where('folder_id', $folderId))
                ->pluck('id');
            $query->whereIn('model_id', $itemIds);
        }

        if ($type === 'image') {
            $query->where(function ($q) {
                $q->where('mime_type', 'like', 'image/%');
            });
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('file_name', 'like', '%' . $search . '%');
            });
        }

        return $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * List brand logo media (Media attached to Brand, collection 'logo').
     * Used by picker when Brendovi folder is selected and gallery has no items.
     */
    public function listBrandLogoMedia(int $perPage = 24, string $type = 'image', ?string $search = null, ?int $page = null): LengthAwarePaginator
    {
        $query = Media::query()
            ->where('model_type', \Modules\Catalog\App\Models\Brand::class)
            ->where('collection_name', 'logo');

        if ($type === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('file_name', 'like', '%' . $search . '%');
            });
        }

        return $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * List product images (Media attached to Product, collection 'images').
     */
    public function listProductImages(int $perPage = 24, string $type = 'image', ?string $search = null, ?int $page = null): LengthAwarePaginator
    {
        $query = Media::query()
            ->where('model_type', Product::class)
            ->where('collection_name', 'images');

        if ($type === 'image') {
            $query->where('mime_type', 'like', 'image/%');
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('file_name', 'like', '%' . $search . '%');
            });
        }

        return $query->orderByDesc('created_at')->paginate($perPage, ['*'], 'page', $page);
    }

    /**
     * Count product images (for Proizvodi folder badge).
     */
    public function getProductImagesCount(): int
    {
        return Media::query()
            ->where('model_type', Product::class)
            ->where('collection_name', 'images')
            ->count();
    }

    /**
     * Count brand logo media (for Brendovi folder badge).
     */
    public function getBrandLogoCount(): int
    {
        return Media::query()
            ->where('model_type', \Modules\Catalog\App\Models\Brand::class)
            ->where('collection_name', 'logo')
            ->count();
    }

    /**
     * Get media by ID.
     */
    public function getMedia(int $id): ?Media
    {
        return Media::find($id);
    }

    /**
     * Delete media by ID. Removes file and media record.
     */
    public function delete(int $mediaId): bool
    {
        $media = Media::find($mediaId);
        if (!$media) {
            return false;
        }

        if ($this->isMediaInUse($mediaId)) {
            return false;
        }

        $model = $media->model;
        activity(LogNames::MEDIA)
            ->performedOn($media)
            ->causedBy(auth()->user())
            ->withProperties(['action' => 'delete', 'file_name' => $media->file_name])
            ->log('media.deleted');

        $media->delete();

        if ($model instanceof MediaItem && $model->getMedia(self::COLLECTION_GALLERY)->isEmpty()) {
            $model->delete();
        }

        return true;
    }

    /**
     * Attach existing media (from gallery or other) to Brand as logo. Copies file into brendovi/ (used only if picker is used elsewhere).
     */
    public function attachBrandLogoFromMediaId(object $brand, int $mediaId): bool
    {
        if (!$brand instanceof \Modules\Catalog\App\Models\Brand) {
            return false;
        }

        $media = Media::find($mediaId);
        if (!$media) {
            return false;
        }

        $path = $media->getPath();
        if (!$path || !file_exists($path) || !is_readable($path)) {
            $url = $media->getUrl();
            if ($url) {
                $brand->addMediaFromUrl($url)->toMediaCollection('logo');
                return true;
            }
            return false;
        }

        // Copy to temp so addMedia moves the copy into brendovi/ and original stays in place
        $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
        $tempPath = sys_get_temp_dir() . '/' . Str::random(16) . '.' . $ext;
        copy($path, $tempPath);
        $mime = $media->mime_type ?: mime_content_type($path);
        $file = new UploadedFile($tempPath, $media->file_name ?? basename($path), $mime, 0, true);
        $this->addBrandLogoFromFile($brand, $file);
        @unlink($tempPath);

        activity(LogNames::MEDIA)
            ->performedOn($brand)
            ->causedBy(auth()->user())
            ->withProperties(['action' => 'attach_logo', 'source_media_id' => $mediaId])
            ->log('media.attached');

        return true;
    }

    /**
     * Attach media (by URL) to a model. Used when selecting from gallery for category/product/etc.
     */
    public function attachMediaToModel(object $model, int $mediaId, string $collection = 'image'): bool
    {
        if (!$model instanceof \Spatie\MediaLibrary\HasMedia) {
            return false;
        }

        if ($model instanceof \Modules\Catalog\App\Models\Brand && $collection === 'logo') {
            return $this->attachBrandLogoFromMediaId($model, $mediaId);
        }

        $media = Media::find($mediaId);
        if (!$media) {
            return false;
        }

        $path = $media->getPath();
        if ($path && file_exists($path) && is_readable($path)) {
            $newMedia = $model->addMedia($path)->preservingOriginal()->toMediaCollection($collection);
        } else {
            $url = $media->getUrl();
            $newMedia = $model->addMediaFromUrl($url)->toMediaCollection($collection);
        }
        $props = $newMedia->custom_properties ?? [];
        $props['source_media_id'] = $mediaId;
        $newMedia->custom_properties = $props;
        $newMedia->save();

        activity(LogNames::MEDIA)
            ->performedOn($model)
            ->causedBy(auth()->user())
            ->withProperties([
                'action' => 'attach',
                'media_id' => $mediaId,
                'model_type' => get_class($model),
                'model_id' => $model->id ?? null,
            ])
            ->log('media.attached');

        return true;
    }

    /**
     * Bulk delete media by IDs. Returns ['deleted' => int, 'skipped' => int].
     */
    public function bulkDelete(array $mediaIds): array
    {
        $deleted = 0;
        $skipped = 0;
        foreach ($mediaIds as $id) {
            if ($this->isMediaInUse((int) $id)) {
                $skipped++;
            } elseif ($this->delete((int) $id)) {
                $deleted++;
            }
        }
        return ['deleted' => $deleted, 'skipped' => $skipped];
    }

    /**
     * Move media items (by media IDs) to a folder.
     */
    public function moveToFolder(array $mediaIds, ?int $folderId): int
    {
        $media = Media::whereIn('id', $mediaIds)
            ->where('model_type', MediaItem::class)
            ->get();
        $itemIds = $media->pluck('model_id')->unique()->filter()->values()->all();
        return MediaItem::whereIn('id', $itemIds)->update(['folder_id' => $folderId ?: null]);
    }

    /**
     * Update media metadata (name/display name and custom_properties: alt, title, description).
     */
    public function updateMetadata(int $mediaId, array $data): bool
    {
        $media = Media::find($mediaId);
        if (!$media) {
            return false;
        }
        if (array_key_exists('name', $data)) {
            $media->name = $data['name'];
        }
        if (!empty($data['file_name']) && $data['file_name'] !== $media->file_name) {
            $this->renameMediaFile($media, $data['file_name']);
        }
        $custom = $media->custom_properties ?? [];
        foreach (['alt', 'title', 'description'] as $key) {
            if (array_key_exists($key, $data)) {
                $custom[$key] = $data[$key];
            }
        }
        $media->custom_properties = $custom;
        $media->save();
        return true;
    }

    /**
     * Get or create a folder by name (under optional parent).
     */
    public function getOrCreateFolderByName(string $name, ?int $parentId = null): MediaFolder
    {
        $folder = MediaFolder::where('name', $name)->where('parent_id', $parentId)->first();
        if (!$folder) {
            $maxPosition = MediaFolder::where('parent_id', $parentId)->max('position') ?? 0;
            $folder = MediaFolder::create([
                'name' => $name,
                'parent_id' => $parentId,
                'position' => $maxPosition + 1,
            ]);
        }
        return $folder;
    }

    /**
     * Get root folders (for sidebar tree) with media count.
     */
    public function getRootFolders(): \Illuminate\Database\Eloquent\Collection
    {
        return MediaFolder::whereNull('parent_id')
            ->orderBy('position')
            ->orderBy('name')
            ->withCount('mediaItems')
            ->with(['children' => fn ($q) => $q->withCount('mediaItems')->orderBy('position')->orderBy('name')])
            ->get();
    }

    /**
     * Get folder tree in jsTree format for picker (recursive, nested).
     */
    public function getFolderTreeForPicker(): array
    {
        $roots = MediaFolder::whereNull('parent_id')
            ->orderBy('position')
            ->orderBy('name')
            ->withCount('mediaItems')
            ->get();

        foreach ($roots as $root) {
            $this->loadFolderChildrenRecursive($root);
        }

        $productCount = $this->getProductImagesCount();
        $tree = [
            ['id' => 'all', 'text' => __('media::media.all_media'), 'children' => []],
            ['id' => 'products', 'text' => __('media::media.folder_products') . ' (' . $productCount . ')', 'children' => []],
            ['id' => '0', 'text' => __('media::media.uncategorized'), 'children' => []],
        ];

        foreach ($roots as $f) {
            $tree[] = $this->folderToJsTreeNode($f);
        }

        return $tree;
    }

    protected function loadFolderChildrenRecursive(MediaFolder $folder): void
    {
        $folder->load(['children' => fn ($q) => $q->withCount('mediaItems')->orderBy('position')->orderBy('name')]);
        foreach ($folder->children as $child) {
            $this->loadFolderChildrenRecursive($child);
        }
    }

    protected function folderToJsTreeNode(MediaFolder $folder): array
    {
        $count = $folder->media_items_count ?? 0;
        if ($folder->name === 'Brendovi') {
            $count += $this->getBrandLogoCount();
        }
        $hasChildren = $folder->relationLoaded('children') && $folder->children->isNotEmpty();

        return [
            'id' => 'folder_' . $folder->id,
            'text' => $folder->name . ' (' . $count . ')',
            'state' => ['opened' => true],
            'children' => $hasChildren
                ? array_map(fn ($c) => $this->folderToJsTreeNode($c), $folder->children->all())
                : [],
        ];
    }

    /**
     * Get IDs of gallery media that are in use (attached to Category, Product, etc.).
     */
    public function getInUseMediaIds(): array
    {
        return Media::where('model_type', '!=', MediaItem::class)
            ->get()
            ->pluck('custom_properties')
            ->filter()
            ->map(fn ($p) => $p['source_media_id'] ?? null)
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Check if folder has any media (direct or in descendants).
     */
    public function folderHasMedia(int $folderId): bool
    {
        $folder = MediaFolder::find($folderId);
        if (!$folder) {
            return false;
        }
        if ($folder->mediaItems()->exists()) {
            return true;
        }
        foreach ($folder->children as $child) {
            if ($this->folderHasMedia($child->id)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if gallery media is used as source for any entity (Category, Product, etc.).
     */
    public function isMediaInUse(int $mediaId): bool
    {
        return Media::where('model_type', '!=', MediaItem::class)
            ->where('custom_properties->source_media_id', $mediaId)
            ->exists();
    }

    /**
     * Update folder name.
     */
    public function updateFolder(int $folderId, string $name): bool
    {
        $folder = MediaFolder::find($folderId);
        if (!$folder) {
            return false;
        }
        $folder->name = $name;
        $folder->save();
        return true;
    }

    /**
     * Delete folder and move its contents to parent (or root).
     * Fails if folder has any media.
     */
    public function deleteFolder(int $folderId): bool
    {
        $folder = MediaFolder::find($folderId);
        if (!$folder) {
            return false;
        }
        if ($this->folderHasMedia($folderId)) {
            return false;
        }
        $newParentId = $folder->parent_id;
        MediaItem::where('folder_id', $folderId)->update(['folder_id' => $newParentId]);
        foreach ($folder->children as $child) {
            $this->deleteFolder($child->id);
        }
        $folder->delete();
        return true;
    }

    /**
     * Add logo file directly to Brand so it is stored under public/storage/brendovi/{id}/
     * (uses BrandPathGenerator). Use this for brand create/edit and modal uploads.
     */
    public function addBrandLogoFromFile(object $brand, UploadedFile $file): Media
    {
        return $brand->addMedia($file)
            ->usingFileName($this->generateSeoFilename($file))
            ->toMediaCollection('logo');
    }

    /**
     * Generate SEO-friendly unique filename: slug-unique8.ext
     */
    protected function generateSeoFilename(UploadedFile $file): string
    {
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $unique = substr(bin2hex(random_bytes(4)), 0, 8);

        return "{$base}-{$unique}.{$ext}";
    }

    /**
     * Rename media file on disk (for SEO - original filename in URL).
     */
    protected function renameMediaFile(Media $media, string $newFileName): void
    {
        $ext = pathinfo($newFileName, PATHINFO_EXTENSION);
        $oldExt = pathinfo($media->file_name, PATHINFO_EXTENSION);
        if (strtolower($ext) !== strtolower($oldExt)) {
            $newFileName = pathinfo($newFileName, PATHINFO_FILENAME) . '.' . $oldExt;
        }
        $disk = \Illuminate\Support\Facades\Storage::disk($media->disk);
        $oldPath = $media->getPathRelativeToRoot();
        $dir = dirname($oldPath);
        $newPath = ($dir === '.' ? '' : $dir . '/') . $newFileName;
        if ($disk->exists($oldPath)) {
            $disk->move($oldPath, $newPath);
            $media->file_name = $newFileName;
            $media->save();
        }
    }
}
