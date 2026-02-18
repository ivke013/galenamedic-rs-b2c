<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Brand;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class BrandControllerTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_index_displays_brands(): void
    {
        Brand::create([
            'name' => ['en' => 'Test Brand'],
            'slug' => ['en' => 'test-brand'],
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
            'name' => ['en' => 'Acme Corp'],
            'slug' => ['en' => 'acme-corp'],
            'status' => 'active',
        ]);
        Brand::create([
            'name' => ['en' => 'Other Brand'],
            'slug' => ['en' => 'other-brand'],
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
            'name' => ['en' => 'Active Brand'],
            'slug' => ['en' => 'active-brand'],
            'status' => 'active',
        ]);
        Brand::create([
            'name' => ['en' => 'Inactive Brand'],
            'slug' => ['en' => 'inactive-brand'],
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
                'name' => ['en' => "Brand $i"],
                'slug' => ['en' => "brand-$i"],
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
            'name' => ['en' => 'Excel Brand'],
            'slug' => ['en' => 'excel-brand'],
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
            'name' => ['en' => 'CSV Brand'],
            'slug' => ['en' => 'csv-brand'],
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
            'name' => ['en' => 'JSON Brand'],
            'slug' => ['en' => 'json-brand'],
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
            'name' => ['en' => 'Alpha Brand'],
            'slug' => ['en' => 'alpha-brand'],
            'status' => 'active',
        ]);
        Brand::create([
            'name' => ['en' => 'Beta Brand'],
            'slug' => ['en' => 'beta-brand'],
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
            'name' => ['en' => 'Active Only'],
            'slug' => ['en' => 'active-only'],
            'status' => 'active',
        ]);
        Brand::create([
            'name' => ['en' => 'Inactive Only'],
            'slug' => ['en' => 'inactive-only'],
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
}
