<?php

namespace Modules\Media\Tests\Unit;

use Illuminate\Contracts\Config\Repository as Config;
use Modules\Media\App\Models\MediaItem;
use Modules\Media\Support\PathGenerator\MediaPathGenerator;
use Modules\Media\Support\UrlGenerator\MediaUrlGenerator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class MediaUrlGeneratorTest extends TestCase
{
    public function test_get_url_returns_media_prefix_for_media_paths(): void
    {
        config(['app.url' => 'http://example.com']);

        $media = new Media;
        $media->id = 1;
        $media->model_type = MediaItem::class;
        $media->model_id = 10;
        $media->file_name = 'proizvod-abc12345.jpg';
        $media->disk = 'public';
        $media->created_at = now();
        $media->updated_at = now();

        $pathGenerator = new MediaPathGenerator;
        $year = now()->format('Y');
        $month = now()->format('m');
        $expectedPath = "media/images/{$year}/{$month}/proizvod-abc12345.jpg";

        $generator = new MediaUrlGenerator($this->app->make(Config::class));
        $generator->setMedia($media);
        $generator->setPathGenerator($pathGenerator);

        $url = $generator->getUrl();

        $this->assertStringStartsWith('http://example.com/media/', $url);
        $this->assertStringNotContainsString('/storage/', $url);
        $this->assertStringContainsString('proizvod-abc12345.jpg', $url);
        $this->assertStringContainsString("images/{$year}/{$month}/", $url);
    }

    public function test_get_url_does_not_contain_storage(): void
    {
        config(['app.url' => 'https://mysite.rs']);

        $media = new Media;
        $media->id = 5;
        $media->model_type = MediaItem::class;
        $media->model_id = 1;
        $media->file_name = 'slika.jpg';
        $media->disk = 'public';
        $media->created_at = now();
        $media->updated_at = now();

        $generator = new MediaUrlGenerator($this->app->make(Config::class));
        $generator->setMedia($media);
        $generator->setPathGenerator(new MediaPathGenerator);

        $url = $generator->getUrl();

        $this->assertStringNotContainsString('storage', $url);
        $this->assertSame('https://mysite.rs/media/images/' . now()->format('Y') . '/' . now()->format('m') . '/slika.jpg', $url);
    }
}
