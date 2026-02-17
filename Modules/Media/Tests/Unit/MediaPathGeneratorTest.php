<?php

namespace Modules\Media\Tests\Unit;

use Modules\Media\App\Models\MediaItem;
use Modules\Media\Support\PathGenerator\MediaPathGenerator;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class MediaPathGeneratorTest extends TestCase
{
    private MediaPathGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->generator = new MediaPathGenerator;
    }

    public function test_get_path_returns_media_images_YYYY_MM_format(): void
    {
        $media = new Media;
        $media->id = 1;
        $media->model_type = MediaItem::class;
        $media->model_id = 10;
        $media->created_at = now();

        $path = $this->generator->getPath($media);

        $year = now()->format('Y');
        $month = now()->format('m');

        $this->assertSame("media/images/{$year}/{$month}/", $path);
    }

    public function test_get_path_for_conversions_uses_same_base_with_conversions_subdir(): void
    {
        $media = new Media;
        $media->id = 2;
        $media->model_type = MediaItem::class;
        $media->model_id = 20;
        $media->created_at = now();

        $path = $this->generator->getPathForConversions($media);

        $year = now()->format('Y');
        $month = now()->format('m');

        $this->assertSame("media/images/{$year}/{$month}/conversions/", $path);
    }

    public function test_get_path_for_responsive_images_uses_same_base_with_responsive_subdir(): void
    {
        $media = new Media;
        $media->id = 3;
        $media->model_type = MediaItem::class;
        $media->model_id = 30;
        $media->created_at = now();

        $path = $this->generator->getPathForResponsiveImages($media);

        $year = now()->format('Y');
        $month = now()->format('m');

        $this->assertSame("media/images/{$year}/{$month}/responsive-images/", $path);
    }

    public function test_path_does_not_include_storage_or_numeric_id_folder(): void
    {
        $media = new Media;
        $media->id = 99;
        $media->model_type = MediaItem::class;
        $media->model_id = 1;
        $media->created_at = now();

        $path = $this->generator->getPath($media);

        $this->assertStringNotContainsString('storage', $path);
        $this->assertStringNotContainsString('/99/', $path);
        $this->assertStringStartsWith('media/images/', $path);
    }
}
