<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\CategoryCustomAttribute;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryCustomAttributeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_creates_attribute_linked_to_category(): void
    {
        $root = Category::where('is_default', true)->first();
        $category = Category::create(['name' => 'Test', 'parent_id' => $root->id]);

        $attr = CategoryCustomAttribute::create([
            'category_id' => $category->id,
            'attribute_code' => 'custom_code',
            'value' => 'custom_value',
        ]);

        $this->assertSame($category->id, $attr->category_id);
        $this->assertSame('custom_code', $attr->attribute_code);
        $this->assertSame('custom_value', $attr->value);
        $this->assertNotNull($attr->category);
    }
}
