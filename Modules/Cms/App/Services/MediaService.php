<?php

namespace Modules\Cms\App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Cms\App\Models\Media;
use Modules\Cms\App\Models\MediaFolder;

class MediaService
{
    private const BASE_PATH = 'cms/media';

    public function upload(UploadedFile $file, array $meta = []): Media
    {
        $path = $file->store(
            self::BASE_PATH . '/' . date('Y') . '/' . date('m'),
            'public'
        );

        return Media::create([
            'folder_id' => $meta['folder_id'] ?? null,
            'store_id' => $meta['store_id'] ?? null,
            'path' => $path,
            'filename' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'alt' => $meta['alt'] ?? null,
            'title' => $meta['title'] ?? null,
            'tags' => $meta['tags'] ?? null,
        ]);
    }

    public function delete(Media $media): bool
    {
        Storage::disk('public')->delete($media->path);
        return $media->delete();
    }

    public function createFolder(string $name, ?int $parentId = null, ?int $storeId = null): MediaFolder
    {
        return MediaFolder::create([
            'parent_id' => $parentId,
            'store_id' => $storeId,
            'name' => $name,
        ]);
    }
}
