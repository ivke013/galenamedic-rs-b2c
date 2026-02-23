<?php

namespace Modules\Media\Support\PathGenerator;

use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Path for MediaItem gallery uploads.
 * When MediaItem has folder (e.g. Brendovi), path: media/brendovi/YYYY/MM/
 * Otherwise: media/images/YYYY/MM/
 */
class MediaPathGenerator implements PathGenerator
{
    public function getPath(Media $media): string
    {
        return $this->getBasePath($media).'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->getBasePath($media).'/conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->getBasePath($media).'/responsive-images/';
    }

    protected function getBasePath(Media $media): string
    {
        $prefix = config('media-library.prefix', '');

        $folderSlug = $this->getFolderSlug($media);
        $datePart = date('Y', strtotime($media->created_at)).'/'.date('m', strtotime($media->created_at));
        $base = 'media/'.($folderSlug ? $folderSlug.'/' : 'images/').$datePart;

        return $prefix !== '' ? $prefix.'/'.$base : $base;
    }

    protected function getFolderSlug(Media $media): string
    {
        $model = $media->model;
        if (!$model || !method_exists($model, 'folder')) {
            return '';
        }
        $folder = $model->folder;
        if (!$folder || !$folder->name) {
            return '';
        }
        return Str::slug($folder->name);
    }
}
