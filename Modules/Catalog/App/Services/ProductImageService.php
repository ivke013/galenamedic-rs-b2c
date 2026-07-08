<?php

namespace Modules\Catalog\App\Services;

use Illuminate\Http\UploadedFile;
use Modules\Catalog\App\Models\Product;
use Modules\Media\App\Services\MediaService;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Product image collection (Spatie "images"): upload, sync, primary, attach from gallery.
 */
final class ProductImageService
{
    public const COLLECTION = 'images';

    public function __construct(
        private readonly MediaService $mediaService,
    ) {}

    /**
     * MD5 content hash for duplicate detection on the same product.
     */
    public function contentHash(string $absolutePath): ?string
    {
        if ($absolutePath === '' || ! is_readable($absolutePath)) {
            return null;
        }

        $hash = @md5_file($absolutePath);

        return $hash !== false ? $hash : null;
    }

    /**
     * Whether the product already has an image with the same binary content.
     */
    public function hasDuplicateContent(Product $product, string $contentHash): bool
    {
        if ($contentHash === '') {
            return false;
        }

        foreach ($product->getMedia(self::COLLECTION) as $media) {
            if ($this->mediaMatchesHash($media, $contentHash)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Remove product images whose IDs are not in $keepMediaIds (DB row + disk via Spatie).
     */
    public function syncImages(Product $product, array $keepMediaIds): int
    {
        $keep = array_values(array_unique(array_filter(array_map('intval', $keepMediaIds))));
        $deleted = 0;

        foreach ($product->getMedia(self::COLLECTION) as $media) {
            if (! in_array((int) $media->id, $keep, true)) {
                $media->delete();
                $deleted++;
            }
        }

        return $deleted;
    }

    /**
     * Mark one image as primary; clears primary flag on siblings.
     */
    public function setPrimary(Product $product, int $mediaId): bool
    {
        $target = $product->getMedia(self::COLLECTION)->firstWhere('id', $mediaId);
        if (! $target) {
            return false;
        }

        foreach ($product->getMedia(self::COLLECTION) as $img) {
            $img->setCustomProperty('is_primary', (int) $img->id === $mediaId);
            $img->save();
        }

        return true;
    }

    /**
     * Upload files to the product; skips byte-identical duplicates already on the product.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array{uploaded: array<int, array{id: int, url: string}>, skipped_duplicates: int}
     */
    public function uploadFiles(Product $product, array $files): array
    {
        $uploaded = [];
        $skippedDuplicates = 0;
        $hadImages = $product->getMedia(self::COLLECTION)->isNotEmpty();

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $hash = $this->contentHash($file->getRealPath() ?: '');
            if ($hash !== null && $this->hasDuplicateContent($product, $hash)) {
                $skippedDuplicates++;

                continue;
            }

            $media = $product->addMedia($file)->toMediaCollection(self::COLLECTION);
            if ($hash !== null) {
                $media->setCustomProperty('content_hash', $hash);
                $media->save();
            }

            $uploaded[] = [
                'id' => $media->id,
                'url' => $media->getUrl(),
            ];
        }

        if (! $hadImages && $uploaded !== []) {
            $firstId = $uploaded[0]['id'];
            $this->setPrimary($product, $firstId);
        }

        return [
            'uploaded' => $uploaded,
            'skipped_duplicates' => $skippedDuplicates,
        ];
    }

    /**
     * Copy a gallery media item onto the product (if not already present by content hash).
     */
    public function attachFromGallery(Product $product, int $galleryMediaId, bool $setPrimary = false): ?Media
    {
        $galleryMedia = Media::find($galleryMediaId);
        if (! $galleryMedia) {
            return null;
        }

        $path = $galleryMedia->getPath();
        $hash = $path ? $this->contentHash($path) : null;
        if ($hash !== null && $this->hasDuplicateContent($product, $hash)) {
            return $product->getMedia(self::COLLECTION)->first(
                fn (Media $m) => $this->mediaMatchesHash($m, $hash)
            );
        }

        if (! $this->mediaService->attachMediaToModel($product, $galleryMediaId, self::COLLECTION)) {
            return null;
        }

        $attached = $product->getMedia(self::COLLECTION)->sortByDesc('id')->first();
        if ($attached && $hash !== null) {
            $attached->setCustomProperty('content_hash', $hash);
            $attached->save();
        }

        if ($setPrimary && $attached) {
            $this->setPrimary($product, $attached->id);
        }

        return $attached;
    }

    /**
     * Delete all images on the product.
     */
    public function deleteAll(Product $product): int
    {
        $count = 0;
        foreach ($product->getMedia(self::COLLECTION) as $media) {
            $media->delete();
            $count++;
        }

        return $count;
    }

    private function mediaMatchesHash(Media $media, string $contentHash): bool
    {
        if ($media->getCustomProperty('content_hash') === $contentHash) {
            return true;
        }

        $path = $media->getPath();
        if ($path && is_readable($path)) {
            return $this->contentHash($path) === $contentHash;
        }

        return false;
    }
}
