<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Modules\Catalog\App\Http\Resources\CategoryTreeResource;
use Modules\Catalog\App\Models\Category;
use Modules\Core\Database\Seeders\CoreDatabaseSeeder;
use Modules\Store\App\Models\Store;
use Modules\Store\Database\Seeders\StoreDatabaseSeeder;
use Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder;
use Tests\TestCase;

class CategoryTreeResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CoreDatabaseSeeder::class);
        $this->seed(StoreDatabaseSeeder::class);
        $this->seed(CatalogDatabaseSeeder::class);
    }

    public function test_node_returns_js_tree_format(): void
    {
        $root = Category::where('is_default', true)->first();
        $resource = new CategoryTreeResource($root);
        $array = $resource->toArray(Request::create('/test'));

        $this->assertSame((string) $root->id, $array['id']);
        $this->assertStringContainsString($root->name, $array['text']);
        $this->assertArrayHasKey('type', $array);
        $this->assertArrayHasKey('state', $array);
        $this->assertArrayHasKey('li_attr', $array);
        $this->assertArrayHasKey('children', $array);
        $this->assertIsArray($array['children']);
    }

    public function test_node_type_is_root_when_root_category(): void
    {
        $root = Category::where('is_default', true)->first();
        $array = CategoryTreeResource::node($root, null, true, null);

        $this->assertSame('root', $array['type']);
        $this->assertTrue($array['state']['opened']);
    }

    public function test_node_type_is_folder_when_has_children(): void
    {
        $root = Category::where('is_default', true)->first();
        $child = Category::create(['name' => 'Child', 'parent_id' => $root->id]);
        $root->load('children');

        $array = CategoryTreeResource::node($root, null, false, $root->id);

        $this->assertSame('folder', $array['type']);
    }

    public function test_node_type_is_default_when_leaf(): void
    {
        $root = Category::where('is_default', true)->first();
        $leaf = Category::create(['name' => 'Leaf', 'parent_id' => $root->id]);

        $array = CategoryTreeResource::node($leaf, null, false, $root->id);

        $this->assertSame('default', $array['type']);
    }

    public function test_build_tree_nodes_recursively_builds_children(): void
    {
        $root = Category::where('is_default', true)->first();
        $child = Category::create(['name' => 'Child', 'parent_id' => $root->id]);
        $root->load(['children']);

        $nodes = CategoryTreeResource::buildTreeNodes(collect([$root]), null, true, null);

        $this->assertCount(1, $nodes);
        $this->assertNotEmpty($nodes[0]['children']);
    }

    public function test_li_attr_includes_data_attributes(): void
    {
        $root = Category::where('is_default', true)->first();
        $array = CategoryTreeResource::node($root, null, true, null);

        $this->assertSame('root', $array['li_attr']['data-type']);
        $this->assertArrayHasKey('data-root-id', $array['li_attr']);
        $this->assertArrayHasKey('data-is-default', $array['li_attr']);
        $this->assertArrayHasKey('data-parent-id', $array['li_attr']);
    }
}
