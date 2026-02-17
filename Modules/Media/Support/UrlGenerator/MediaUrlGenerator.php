<?php

namespace Modules\Media\Support\UrlGenerator;

use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;

/**
 * Generates /media/... URLs for media stored under media/images/ path.
 * Replaces /storage/media/... with /media/... for SEO-friendly image URLs.
 */
class MediaUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        $path = $this->getPathRelativeToRoot();

        if (str_starts_with($path, 'media/')) {
            $baseUrl = rtrim(config('app.url'), '/');
            $url = $baseUrl.'/media/'.ltrim(substr($path, 6), '/');

            return $this->versionUrl($url);
        }

        return parent::getUrl();
    }
}
