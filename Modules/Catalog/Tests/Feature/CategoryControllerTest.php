<?php

namespace Modules\Catalog\Tests\Feature;

use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CategoryControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Category $category;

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

        $root = Category::where('is_default', true)->first();
        $this->category = Category::create(['name' => 'Test Category', 'parent_id' => $root->id]);
        $store = Store::first();
        $this->category->stores()->attach($store->id, [
            'slug' => 'test-category',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
    }

    public function test_update_with_all_store_views_applies_fields_to_all_stores(): void
    {
        $store2 = Store::create([
            'name' => 'Store 2',
            'domain' => 'store2.local',
            'code' => 'S2',
            'is_active' => true,
        ]);
        $this->category->stores()->attach($store2->id, [
            'slug' => 'test-category',
            'is_active' => true,
            'include_in_menu' => false,
            'position' => 2,
            'display_mode' => 'products',
            'sort_by' => 'name',
        ]);

        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.update', $this->category),
            [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => 'Test Category Updated',
                'store_id' => '',
                'slug' => 'updated-slug',
                'enabled' => '1',
                'include_in_menu' => '1',
                'description_above' => '<p>Desc above</p>',
                'description_below' => '<p>Desc below</p>',
                'display_mode' => 'page',
                'sort_by' => 'price',
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['saved' => true]);

        $this->category->refresh();
        foreach ($this->category->stores as $store) {
            $pivot = $this->category->stores()->where('stores.id', $store->id)->first()->pivot;
            $this->assertSame('updated-slug', $pivot->slug);
            $this->assertTrue((bool) $pivot->include_in_menu);
            $this->assertSame('page', $pivot->display_mode);
            $this->assertSame('price', $pivot->sort_by);
        }
    }

    public function test_update_with_specific_store_updates_only_that_store(): void
    {
        $store = Store::first();
        $response = $this->actingAs($this->admin)->putJson(
            route('catalog.categories.update', $this->category),
            [
                '_token' => csrf_token(),
                '_method' => 'PUT',
                'name' => 'Test Category Updated',
                'store_id' => (string) $store->id,
                'slug' => 'store-specific-slug',
                'enabled' => '1',
                'include_in_menu' => '1',
            ],
            ['Accept' => 'application/json', 'X-Requested-With' => 'XMLHttpRequest']
        );

        $response->assertOk();
        $response->assertJson(['saved' => true]);

        $pivot = $this->category->stores()->where('stores.id', $store->id)->first()->pivot;
        $this->assertSame('store-specific-slug', $pivot->slug);
    }
}
