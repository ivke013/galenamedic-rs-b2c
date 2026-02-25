<?php

namespace Modules\Media\Support\PathGenerator;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * ProductVariant images path: proizvodi/{product_id}/
 * Ista mapa kao i glavna slika proizvoda (ProductPathGenerator).
 */
class ProductVariantPathGenerator implements PathGenerator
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
        $variant = $media->model;
        $productId = $variant instanceof \Modules\Catalog\App\Models\ProductVariant
            ? (int) $variant->product_id
            : (int) $media->model_id;

        $base = 'proizvodi/'.$productId;

        return $prefix !== '' ? $prefix.'/'.$base : $base;
    }
}
