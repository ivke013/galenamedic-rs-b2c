<?php

namespace Modules\Catalog\Tests\Unit;

use App\Activity\LogNames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Actions\RevertCategoryAction;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\CategoryCustomAttribute;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Modules\UserManager\App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class RevertCategoryActionTest extends TestCase
{
    use RefreshDatabase;

    private RevertCategoryAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->action = $this->app->make(RevertCategoryAction::class);
    }

    public function test_execute_returns_reverted_false_when_no_old_data(): void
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

        $activity = Activity::create([
            'log_name' => LogNames::CATALOG,
            'description' => 'updated',
            'subject_type' => $category->getMorphClass(),
            'subject_id' => $category->id,
            'causer_type' => User::class,
            'causer_id' => 1,
            'properties' => ['foo' => 'bar'],
        ]);

        $result = $this->action->execute($category, $activity->id);

        $this->assertSame(['reverted' => false, 'message' => 'No revert data in this revision.'], $result);
    }

    public function test_execute_restores_name_from_old_snapshot(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $category = Category::create(['name' => 'Original Name', 'parent_id' => $root->id]);
        $category->stores()->attach($store->id, [
            'slug' => 'original-slug',
            'is_active' => true,
            'include_in_menu' => true,
            'position' => 1,
            'display_mode' => 'products_and_page',
            'sort_by' => 'position',
        ]);

        $activity = Activity::create([
            'log_name' => LogNames::CATALOG,
            'description' => 'updated',
            'subject_type' => $category->getMorphClass(),
            'subject_id' => $category->id,
            'causer_type' => User::class,
            'causer_id' => 1,
            'properties' => [
                'old' => [
                    'name' => 'Reverted Name',
                    'pivot' => [
                        $store->id => [
                            'slug' => 'original-slug',
                            'is_active' => true,
                            'include_in_menu' => true,
                        ],
                    ],
                ],
            ],
        ]);

        $category->update(['name' => 'Changed Name']);
        $result = $this->action->execute($category, $activity->id);

        $this->assertSame(['reverted' => true], $result);
        $category->refresh();
        $this->assertSame('Reverted Name', $category->name);
    }

    public function test_execute_restores_custom_attributes(): void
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
        $category->customAttributes()->create(['attribute_code' => 'custom_1', 'value' => 'original']);

        $activity = Activity::create([
            'log_name' => LogNames::CATALOG,
            'description' => 'updated',
            'subject_type' => $category->getMorphClass(),
            'subject_id' => $category->id,
            'causer_type' => User::class,
            'causer_id' => 1,
            'properties' => [
                'old' => [
                    'name' => 'Test',
                    'custom_attributes' => ['custom_1' => 'reverted_value', 'custom_2' => 'new_attr'],
                    'pivot' => [
                        $store->id => [
                            'slug' => 'test',
                            'is_active' => true,
                            'include_in_menu' => true,
                        ],
                    ],
                ],
            ],
        ]);

        $category->customAttributes()->delete();
        $category->customAttributes()->create(['attribute_code' => 'custom_1', 'value' => 'changed']);

        $result = $this->action->execute($category, $activity->id);

        $this->assertSame(['reverted' => true], $result);
        $attrs = $category->fresh()->customAttributes->keyBy('attribute_code');
        $this->assertSame('reverted_value', $attrs->get('custom_1')?->value);
        $this->assertSame('new_attr', $attrs->get('custom_2')?->value);
    }
}
