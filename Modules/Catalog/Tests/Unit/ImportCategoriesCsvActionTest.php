<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Modules\Catalog\App\Actions\ImportCategoriesCsvAction;
use Modules\Catalog\App\Models\Category;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class ImportCategoriesCsvActionTest extends TestCase
{
    use RefreshDatabase;

    private ImportCategoriesCsvAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
        $this->action = $this->app->make(ImportCategoriesCsvAction::class);
    }

    public function test_execute_creates_categories_from_csv(): void
    {
        $root = Category::where('is_default', true)->first();
        $csv = "name,slug\nFoo Category,foo-category\nBar Category,bar-category";
        $file = UploadedFile::fake()->createWithContent('categories.csv', $csv);
        $mappings = ['name' => 'name', 'slug' => 'slug'];

        $result = $this->action->execute($file, $mappings, $root->id);

        $this->assertSame(2, $result['created']);
        $this->assertEmpty($result['errors']);
        $this->assertDatabaseHas('categories', ['name' => 'Foo Category']);
        $this->assertDatabaseHas('categories', ['name' => 'Bar Category']);
    }

    public function test_execute_creates_parents_by_path(): void
    {
        $root = Category::where('is_default', true)->first();
        $csv = "name,parent_path\nElectronics,\nPhones,Electronics\nSmartphones,Electronics/Phones";
        $file = UploadedFile::fake()->createWithContent('categories.csv', $csv);
        $mappings = ['name' => 'name', 'parent_path' => 'parent_path'];

        $result = $this->action->execute($file, $mappings, $root->id);

        $this->assertSame(3, $result['created']);
        $electronics = Category::where('name', 'Electronics')->first();
        $this->assertNotNull($electronics);
        $this->assertSame($root->id, $electronics->parent_id);

        $phones = Category::where('name', 'Phones')->first();
        $this->assertNotNull($phones);
        $this->assertSame($electronics->id, $phones->parent_id);

        $smartphones = Category::where('name', 'Smartphones')->first();
        $this->assertNotNull($smartphones);
        $this->assertSame($phones->id, $smartphones->parent_id);
    }

    public function test_execute_attaches_to_stores(): void
    {
        $root = Category::where('is_default', true)->first();
        $store = Store::first();
        $store->update(['root_category_id' => $root->id]);
        $csv = "name\nImported Category";
        $file = UploadedFile::fake()->createWithContent('categories.csv', $csv);
        $mappings = ['name' => 'name'];

        $result = $this->action->execute($file, $mappings, $root->id);

        $this->assertSame(1, $result['created']);
        $cat = Category::where('name', 'Imported Category')->first();
        $this->assertTrue($cat->stores()->where('stores.id', $store->id)->exists());
    }

    public function test_execute_skips_empty_name_rows(): void
    {
        $root = Category::where('is_default', true)->first();
        $csv = "name,slug\n,empty-slug\nValid Name,valid-slug";
        $file = UploadedFile::fake()->createWithContent('categories.csv', $csv);
        $mappings = ['name' => 'name', 'slug' => 'slug'];

        $result = $this->action->execute($file, $mappings, $root->id);

        $this->assertSame(1, $result['created']);
        $this->assertDatabaseHas('categories', ['name' => 'Valid Name']);
    }

    public function test_execute_throws_when_file_empty(): void
    {
        $file = UploadedFile::fake()->createWithContent('empty.csv', '');
        $mappings = ['name' => 'name'];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('empty');

        $this->action->execute($file, $mappings);
    }
}
