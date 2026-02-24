<?php

namespace Modules\Media\Support\PathGenerator;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Brand logo path: brendovi/{media_id}/
 * Stores brand logos in public/storage/brendovi/ for brand create/edit uploads.
 */
class BrandPathGenerator implements PathGenerator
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

        $base = 'brendovi/'.$media->getKey();

        return $prefix !== '' ? $prefix.'/'.$base : $base;
    }
}
