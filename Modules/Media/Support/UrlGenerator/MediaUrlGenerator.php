<?php

namespace Modules\Media\Support\UrlGenerator;

use Spatie\MediaLibrary\Support\UrlGenerator\DefaultUrlGenerator;

/**
 * Generates /media/... URLs for media stored under media/images/ path.
 * Replaces /storage/media/... with /media/... for SEO-friendly image URLs.
 * Brand logos (brendovi/ and legacy media/brendovi/) use disk URL (/storage/...) so they resolve.
 */
class MediaUrlGenerator extends DefaultUrlGenerator
{
    public function getUrl(): string
    {
        $path = $this->getPathRelativeToRoot();

        // Brand logos: brendovi/{id}/ or legacy media/brendovi/ — use disk URL (/storage/...) so no 404
        if (str_starts_with($path, 'brendovi/') || str_starts_with($path, 'media/brendovi/')) {
            return parent::getUrl();
        }

        if (str_starts_with($path, 'media/')) {
            $baseUrl = rtrim(config('app.url'), '/');
            $url = $baseUrl.'/media/'.ltrim(substr($path, 6), '/');

            return $this->versionUrl($url);
        }

        return parent::getUrl();
    }
}
