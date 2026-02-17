<?php

namespace Modules\Media\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Media\App\Models\MediaItem;
use Modules\Media\App\Services\MediaService;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\UserManager\App\Models\User;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class MediaSeoUrlsTest extends TestCase
{
    use RefreshDatabase;

    private const MINIMAL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private MediaService $service;

    private function createFakeImage(string $name = 'test.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::MINIMAL_PNG));
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);

        $this->service = $this->app->make(MediaService::class);
        $this->actingAs(User::factory()->create());
    }

    public function test_upload_produces_url_without_storage(): void
    {
        $file = $this->createFakeImage('proizvod-slika.png');

        $media = $this->service->uploadToGallery($file);

        $url = $media->getUrl();

        $this->assertStringNotContainsString('/storage/', $url);
        $this->assertStringContainsString('/media/', $url);
    }

    public function test_upload_produces_url_with_media_images_YYYY_MM_structure(): void
    {
        $file = $this->createFakeImage('moj-proizvod.jpg');

        $media = $this->service->uploadToGallery($file);

        $url = $media->getUrl();

        $year = now()->format('Y');
        $month = now()->format('m');

        $this->assertStringContainsString("/media/images/{$year}/{$month}/", $url);
    }

    public function test_upload_filename_has_seo_slug_and_unique_suffix(): void
    {
        $file = $this->createFakeImage('Medicinski Aparat.png');

        $media = $this->service->uploadToGallery($file);

        $this->assertMatchesRegularExpression('/^medicinski-aparat-[a-f0-9]{8}\.png$/', $media->file_name);
    }

    public function test_uploaded_file_stored_under_media_images_path(): void
    {
        $file = $this->createFakeImage('test-file.png');

        $media = $this->service->uploadToGallery($file);

        $year = now()->format('Y');
        $month = now()->format('m');

        $path = "media/images/{$year}/{$month}/{$media->file_name}";

        $this->assertTrue(Storage::disk('public')->exists($path));
    }
}
