<?php

namespace Modules\Catalog\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Modules\Catalog\App\Models\Attribute;
use Modules\Catalog\App\Models\Category;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\ProductVariant;
use Modules\Catalog\App\Services\CategoryFilterService;
use Modules\Store\App\Models\Store;
use Tests\TestCase;

class CategoryFilterServiceTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private Category $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Modules\Core\Database\Seeders\CoreDatabaseSeeder::class);
        $this->seed(\Modules\Store\Database\Seeders\StoreDatabaseSeeder::class);
        $this->seed(\Modules\Catalog\Database\Seeders\CatalogDatabaseSeeder::class);

        $this->root = Category::where('is_default', true)->first();
        $this->store = Store::create([
            'name' => 'Test Shop',
            'domain' => 'test.local',
            'code' => 'TST',
            'is_active' => true,
            'root_category_id' => $this->root->id,
        ]);
    }

    public function test_resolve_filterable_attribute_ids_returns_parent_only_when_no_selection(): void
    {
        $cat = Category::create(['name' => 'Parent', 'parent_id' => $this->root->id]);
        $cat->stores()->attach($this->store->id, [
            'slug' => 'parent',
            'is_active' => true,
            'is_anchor' => true,
            'filterable_attribute_ids' => [1, 2],
        ]);
        $ids = CategoryFilterService::resolveFilterableAttributeIds($cat, $this->store->id, [], [$cat->id]);
        $this->assertEqualsCanonicalizing([1, 2], $ids);
    }

    public function test_resolve_filterable_attribute_ids_union_when_multiple_categories_selected(): void
    {
        $parent = Category::create(['name' => 'Parent', 'parent_id' => $this->root->id]);
        $parent->stores()->attach($this->store->id, [
            'slug' => 'parent',
            'is_active' => true,
            'is_anchor' => true,
            'filterable_attribute_ids' => [1, 2],
        ]);
        $childA = Category::create(['name' => 'Child A', 'parent_id' => $parent->id]);
        $childA->stores()->attach($this->store->id, [
            'slug' => 'child-a',
            'is_active' => true,
            'filterable_attribute_ids' => [2, 3],
        ]);
        $childB = Category::create(['name' => 'Child B', 'parent_id' => $parent->id]);
        $childB->stores()->attach($this->store->id, [
            'slug' => 'child-b',
            'is_active' => true,
            'filterable_attribute_ids' => [3, 4],
        ]);
        $validBaseIds = [$parent->id, $childA->id, $childB->id];
        $ids = CategoryFilterService::resolveFilterableAttributeIds($parent, $this->store->id, [$childA->id, $childB->id], $validBaseIds);
        $this->assertEqualsCanonicalizing([1, 2, 3, 4], $ids);
    }

    public function test_apply_brand_filter_to_query(): void
    {
        $cat = Category::create(['name' => 'Cat', 'parent_id' => $this->root->id]);
        $cat->stores()->attach($this->store->id, ['slug' => 'cat', 'is_active' => true]);
        $q = Product::query()
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $cat->id))
            ->where('enabled', true);
        $req = Request::create('/test', 'GET', ['filter_brand' => [1, 2]]);
        $q = CategoryFilterService::applyBrandFilterToQuery($q, $req);
        $this->assertStringContainsString('brand_id', $q->toSql());
    }

    public function test_build_filterable_attributes_includes_variant_attributes(): void
    {
        if (! Schema::hasTable('product_variants') || ! Schema::hasTable('product_variant_attribute')) {
            $this->markTestSkipped('product_variants tables not available');
        }

        $cat = Category::create(['name' => 'Wheelchairs', 'parent_id' => $this->root->id]);
        $cat->stores()->attach($this->store->id, [
            'slug' => 'wheelchairs',
            'is_active' => true,
            'is_anchor' => true,
            'filterable_attribute_ids' => [],
        ]);

        $attr = Attribute::create(['name' => 'Boja', 'code' => 'boja', 'type' => 'select']);
        $cat->stores()->updateExistingPivot($this->store->id, ['filterable_attribute_ids' => [$attr->id]]);

        $product = Product::create([
            'name' => 'Invalidska kolica',
            'sku' => 'IC-001',
            'type' => 'configurable',
            'price' => 100,
            'enabled' => true,
        ]);
        $product->categories()->attach($cat->id, ['position' => 0]);
        $product->stores()->attach($this->store->id);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'sku' => 'IC-001-Crvena',
            'price' => 100,
            'enabled' => true,
        ]);
        $variant->attributes()->attach($attr->id, ['value' => 'Crvena']);

        $req = Request::create('/test');
        $result = CategoryFilterService::buildFilterableAttributes(
            $cat,
            $this->store->id,
            [$cat->id],
            $req,
            [$attr->id],
            0,
            1000,
            true
        );

        $this->assertGreaterThanOrEqual(1, $result->count(), 'Should have at least one filterable attribute');
        $bojaAttr = $result->firstWhere('id', $attr->id);
        $this->assertNotNull($bojaAttr, 'Boja attribute should be in result');
        $values = collect($bojaAttr['values'] ?? [])->map(fn ($v) => is_array($v) ? ($v['value'] ?? $v) : $v)->values()->all();
        $this->assertContains('Crvena', $values, 'Variant attribute value Crvena should appear in filter');
    }
}
