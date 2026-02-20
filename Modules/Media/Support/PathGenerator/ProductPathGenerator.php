<?php

namespace Modules\Media\Support\PathGenerator;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Product images path: proizvodi/{model_id}/
 * Stores all product images in the Media module "proizvodi" folder.
 */
class ProductPathGenerator implements PathGenerator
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

        $base = 'proizvodi/'.($media->model_id ?? $media->getKey());

        return $prefix !== '' ? $prefix.'/'.$base : $base;
    }
}
