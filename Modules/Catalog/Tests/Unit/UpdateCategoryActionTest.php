<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\Catalog\App\Actions\UpdateCategoryAction;
use Modules\Catalog\App\Models\Category;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

/** Request that provides validated() for unit testing UpdateCategoryAction */
class UpdateCategoryActionTestRequest extends Request
{
    private array $validatedData = [];

    public function setValidated(array $data): self
    {
        $this->validatedData = $data;
        return $this;
    }

    public function validated($key = null, $default = null)
    {
        if ($key === null) {
            return $this->validatedData;
        }
        return \Illuminate\Support\Arr::get($this->validatedData, $key, $default);
    }
}

class UpdateCategoryActionTest extends TestCase
{
    use RefreshDatabase;

    private UpdateCategoryAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->action = $this->app->make(UpdateCategoryAction::class);
    }

    public function test_execute_updates_name(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Original', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'original',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $request = $this->createValidRequest([
            'name' => 'Updated Name',
            'store_id' => (string) $store->id,
            'slug' => 'original',
            'enabled' => '1',
            'include_in_menu' => '1',
        ], $category);

        $result = $this->action->execute($category, $request);

        $this->assertTrue($result['saved']);
        $category->refresh();
        $this->assertSame('Updated Name', $category->name);
    }

    public function test_execute_updates_pivot_for_single_store(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => false,
            'position' => 1,
            'display_mode' => 'products',
            'sort_by' => 'name',
        ]);

        $request = $this->createValidRequest([
            'name' => 'Test',
            'store_id' => (string) $store->id,
            'slug' => 'new-slug',
            'enabled' => '1',
            'include_in_menu' => '1',
            'display_mode' => 'page',
            'sort_by' => 'price',
            'description_above' => '<p>Above</p>',
            'description_below' => '<p>Below</p>',
        ], $category);

        $result = $this->action->execute($category, $request);

        $this->assertTrue($result['saved']);
        $pivot = $category->stores()->where('stores.id', $store->id)->first()->pivot;
        $this->assertSame('new-slug', $pivot->slug);
        $this->assertTrue((bool) $pivot->include_in_menu);
        $this->assertSame('page', $pivot->display_mode);
        $this->assertSame('price', $pivot->sort_by);
        $this->assertSame('<p>Above</p>', $pivot->description_above);
        $this->assertSame('<p>Below</p>', $pivot->description_below);
    }

    public function test_execute_updates_custom_attributes(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'test',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);
        $category->customAttributes()->create(['attribute_code' => 'old_attr', 'value' => 'old_value']);

        $request = $this->createValidRequest([
            'name' => 'Test',
            'store_id' => (string) $store->id,
            'slug' => 'test',
            'enabled' => '1',
            'include_in_menu' => '1',
            'custom_attributes' => [
                'new_attr' => 'new_value',
                'another' => 'value2',
            ],
        ], $category);

        $this->action->execute($category, $request);

        $category->refresh();
        $category->load('customAttributes');
        $this->assertCount(2, $category->customAttributes);
        $attrs = $category->customAttributes->keyBy('attribute_code');
        $this->assertSame('new_value', $attrs->get('new_attr')?->value);
        $this->assertSame('value2', $attrs->get('another')?->value);
    }

    public function test_execute_throws_when_slug_taken(): void
    {
        $categoryService = $this->app->make(\Modules\Catalog\App\Services\CategoryService::class);
        $root = Category::where('is_default', true)->first();
        $store = Store::first();

        $category1 = Category::create(['name' => 'Category 1', 'parent_id' => $root->id]);
        $categoryService->attachToStore($category1, $store->id, ['slug' => 'taken-slug']);

        $category2 = Category::create(['name' => 'Category 2', 'parent_id' => $root->id]);
        $categoryService->attachToStore($category2, $store->id, ['slug' => 'category-2']);

        $request = $this->createValidRequest([
            'name' => 'Category 2',
            'store_id' => (string) $store->id,
            'slug' => 'taken-slug',
            'enabled' => '1',
            'include_in_menu' => '1',
        ], $category2);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $this->expectExceptionMessage('slug');

        $this->action->execute($category2, $request);
    }

    private function createValidRequest(array $data, Category $category): UpdateCategoryActionTestRequest
    {
        $defaults = [
            'name' => 'Test Category',
            'store_id' => null,
            'slug' => null,
            'enabled' => true,
            'include_in_menu' => false,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ];
        $data = array_merge($defaults, $data);

        $request = UpdateCategoryActionTestRequest::create('/test', 'PUT', $data);
        $request->merge($data);
        $request->setValidated(array_intersect_key($data, array_flip(['name', 'slug', 'display_mode', 'sort_by'])));

        return $request;
    }
}
