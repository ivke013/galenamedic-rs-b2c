<?php

namespace Modules\Media\Tests\Stubs;

use Illuminate\Support\Facades\Http;
use Spatie\MediaLibrary\Downloaders\Downloader;
use Spatie\MediaLibrary\MediaCollections\Exceptions\UnreachableUrl;

/**
 * Test downloader that uses Laravel Http client (so Http::fake works).
 */
class HttpMediaDownloader implements Downloader
{
    public function getTempFile(string $url): string
    {
        $response = Http::get($url);

        if (!$response->successful()) {
            throw UnreachableUrl::create($url);
        }

        $temporaryFile = tempnam(sys_get_temp_dir(), 'media-library');
        file_put_contents($temporaryFile, $response->body());

        return $temporaryFile;
    }
}
