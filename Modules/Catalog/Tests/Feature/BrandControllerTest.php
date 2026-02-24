<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Modules\Catalog\App\Models\Brand;
use Modules\UserManager\App\Models\User;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class BrandControllerTest extends TestCase
{
    use RefreshDatabase;

    private const MINIMAL_PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Theme::set('admin-default');
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('Admin');
    }

    private function createFakeImage(string $name = 'logo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::MINIMAL_PNG));
    }

    public function test_index_displays_brands(): void
    {
        Brand::create([
            'name' => 'Test Brand',
            'slug' => 'test-brand',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.index'));

        $response->assertOk();
        $response->assertViewIs('catalog::brands.index');
        $response->assertSee('Test Brand', false);
    }

    public function test_index_filters_by_search(): void
    {
        Brand::create([
            'name' => 'Acme Corp',
            'slug' => 'acme-corp',
            'status' => 'active',
        ]);
        Brand::create([
            'name' => 'Other Brand',
            'slug' => 'other-brand',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.index', ['search' => 'Acme']));

        $response->assertOk();
        $response->assertSee('Acme Corp', false);
        $response->assertDontSee('Other Brand', false);
    }

    public function test_index_filters_by_status(): void
    {
        Brand::create([
            'name' => 'Active Brand',
            'slug' => 'active-brand',
            'status' => 'active',
        ]);
        Brand::create([
            'name' => 'Inactive Brand',
            'slug' => 'inactive-brand',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.index', ['status' => 'inactive']));

        $response->assertOk();
        $response->assertSee('Inactive Brand', false);
        $response->assertDontSee('Active Brand', false);
    }

    public function test_index_pagination_per_page(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            Brand::create([
                'name' => "Brand $i",
                'slug' => "brand-$i",
                'status' => 'active',
            ]);
        }

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.index', ['per_page' => 10]));

        $response->assertOk();
        $brands = $response->viewData('brands');
        $this->assertSame(10, $brands->count());
        $this->assertSame(15, $brands->total());
    }

    public function test_export_excel_returns_successful_response(): void
    {
        Brand::create([
            'name' => 'Excel Brand',
            'slug' => 'excel-brand',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.export', ['format' => 'excel']));

        $response->assertOk();
        $response->assertHeader('Content-Disposition');
        $this->assertStringContainsString('spreadsheet', $response->headers->get('Content-Type') ?? '');
    }

    public function test_export_csv_returns_successful_response(): void
    {
        Brand::create([
            'name' => 'CSV Brand',
            'slug' => 'csv-brand',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.export', ['format' => 'csv']));

        $response->assertOk();
        $response->assertHeader('Content-Disposition');
        $content = $response->streamedContent();
        $this->assertStringContainsString('CSV Brand', $content);
    }

    public function test_export_json_returns_successful_response(): void
    {
        Brand::create([
            'name' => 'JSON Brand',
            'slug' => 'json-brand',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.export', ['format' => 'json']));

        $response->assertOk();
        $response->assertHeader('Content-Disposition');
        $response->assertHeader('Content-Type', 'application/json');
        $data = json_decode($response->getContent(), true);
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);
        $this->assertSame('JSON Brand', $data[0]['name']);
        $this->assertSame('json-brand', $data[0]['slug']);
    }

    public function test_export_filters_by_search(): void
    {
        Brand::create([
            'name' => 'Alpha Brand',
            'slug' => 'alpha-brand',
            'status' => 'active',
        ]);
        Brand::create([
            'name' => 'Beta Brand',
            'slug' => 'beta-brand',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.export', [
            'format' => 'csv',
            'search' => 'Alpha',
        ]));

        $response->assertOk();
        $content = $response->streamedContent();
        $this->assertStringContainsString('Alpha Brand', $content);
        $this->assertStringNotContainsString('Beta Brand', $content);
    }

    public function test_export_filters_by_status(): void
    {
        Brand::create([
            'name' => 'Active Only',
            'slug' => 'active-only',
            'status' => 'active',
        ]);
        Brand::create([
            'name' => 'Inactive Only',
            'slug' => 'inactive-only',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($this->admin)->get(route('catalog.brands.export', [
            'format' => 'json',
            'status' => 'inactive',
        ]));

        $response->assertOk();
        $data = json_decode($response->getContent(), true);
        $this->assertCount(1, $data);
        $this->assertSame('Inactive Only', $data[0]['name']);
        $this->assertSame('inactive', $data[0]['status']);
    }

    public function test_store_with_logo_creates_brand_and_media(): void
    {
        Storage::fake('public');

        $file = $this->createFakeImage('brand-logo.png');

        $response = $this->actingAs($this->admin)->post(route('catalog.brands.store'), [
            'name' => 'New Brand With Logo',
            'slug' => 'new-brand-with-logo',
            'status' => 'active',
            'logo' => $file,
        ]);

        $response->assertRedirect(route('catalog.brands.index'));
        $brand = Brand::where('slug', 'new-brand-with-logo')->first();
        $this->assertNotNull($brand);
        $this->assertSame('New Brand With Logo', $brand->name);

        $media = Media::where('model_type', Brand::class)
            ->where('model_id', $brand->id)
            ->where('collection_name', 'logo')
            ->first();
        $this->assertNotNull($media, 'Brand logo media record should exist in database');
        $this->assertNotEmpty($brand->fresh()->getFirstMediaUrl('logo'));

        $relativePath = 'brendovi/' . $media->id . '/' . $media->file_name;
        $this->assertTrue(
            Storage::disk('public')->exists($relativePath),
            "Logo file should be stored at: {$relativePath}"
        );
    }

    public function test_store_without_logo_creates_brand(): void
    {
        $response = $this->actingAs($this->admin)->post(route('catalog.brands.store'), [
            'name' => 'Brand No Logo',
            'slug' => 'brand-no-logo',
            'status' => 'active',
        ]);

        $response->assertRedirect(route('catalog.brands.index'));
        $brand = Brand::where('slug', 'brand-no-logo')->first();
        $this->assertNotNull($brand);
        $this->assertCount(0, $brand->getMedia('logo'));
    }

    public function test_update_with_logo_replaces_logo(): void
    {
        Storage::fake('public');

        $brand = Brand::create([
            'name' => 'Update Logo Brand',
            'slug' => 'update-logo-brand',
            'status' => 'active',
        ]);

        $file = $this->createFakeImage('new-logo.png');

        $response = $this->actingAs($this->admin)->post(route('catalog.brands.update', $brand), [
            '_method' => 'PUT',
            '_token' => csrf_token(),
            'name' => 'Update Logo Brand',
            'slug' => 'update-logo-brand',
            'status' => 'active',
            'logo' => $file,
        ]);

        $response->assertRedirect(route('catalog.brands.index'));
        $brand->refresh();
        $this->assertCount(1, $brand->getMedia('logo'));
        $this->assertStringContainsString('new-logo', $brand->getFirstMedia('logo')->file_name);
    }

    public function test_update_with_remove_image_clears_logo(): void
    {
        Storage::fake('public');

        $brand = Brand::create([
            'name' => 'Remove Logo Brand',
            'slug' => 'remove-logo-brand',
            'status' => 'active',
        ]);
        $file = $this->createFakeImage('to-remove.png');
        $brand->addMedia($file)->usingFileName('to-remove.png')->toMediaCollection('logo');
        $this->assertCount(1, $brand->fresh()->getMedia('logo'));

        $response = $this->actingAs($this->admin)->post(route('catalog.brands.update', $brand), [
            '_method' => 'PUT',
            '_token' => csrf_token(),
            'name' => 'Remove Logo Brand',
            'slug' => 'remove-logo-brand',
            'status' => 'active',
            'remove_image' => '1',
        ]);

        $response->assertRedirect(route('catalog.brands.index'));
        $this->assertCount(0, $brand->fresh()->getMedia('logo'));
    }
}
