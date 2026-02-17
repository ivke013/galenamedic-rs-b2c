<?php

namespace Modules\Media\Support\PathGenerator;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * WordPress-style path: media/images/YYYY/MM/
 * Used for MediaItem gallery uploads - SEO-friendly URLs without storage/ or numeric ID in path.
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

        $base = 'media/images/'.date('Y', strtotime($media->created_at)).'/'.date('m', strtotime($media->created_at));

        return $prefix !== '' ? $prefix.'/'.$base : $base;
    }
}
