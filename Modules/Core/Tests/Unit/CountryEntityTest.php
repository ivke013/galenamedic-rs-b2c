<?php

namespace Modules\Core\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\App\Entities\Country;
use Tests\TestCase;

class CountryEntityTest extends TestCase
{
    use RefreshDatabase;

    public function test_scope_active_filters_active_countries(): void
    {
        Country::create(['code' => 'RS', 'iso3' => 'SRB', 'name' => 'Srbija', 'phone_code' => '+381', 'is_active' => true, 'sort_order' => 1]);
        Country::create(['code' => 'XX', 'iso3' => 'XXX', 'name' => 'Test', 'phone_code' => '+1', 'is_active' => false, 'sort_order' => 99]);

        $active = Country::active()->get();

        $this->assertCount(1, $active);
        $this->assertTrue($active->first()->is_active);
        $this->assertSame('RS', $active->first()->code);
    }

    public function test_scope_sorted_orders_by_sort_order_then_name(): void
    {
        Country::create(['code' => 'ZZ', 'iso3' => 'ZZZ', 'name' => 'Zeta', 'phone_code' => '+1', 'is_active' => true, 'sort_order' => 10]);
        Country::create(['code' => 'AA', 'iso3' => 'AAA', 'name' => 'Alpha', 'phone_code' => '+1', 'is_active' => true, 'sort_order' => 1]);

        $sorted = Country::sorted()->get();

        $this->assertSame('AA', $sorted->first()->code);
        $this->assertSame('ZZ', $sorted->last()->code);
    }

    public function test_fillable_attributes(): void
    {
        $country = new Country;
        $expected = ['code', 'iso3', 'name', 'phone_code', 'is_active', 'sort_order'];

        $this->assertEquals($expected, $country->getFillable());
    }

    public function test_casts_is_active_as_boolean(): void
    {
        $country = Country::create([
            'code' => 'TS',
            'iso3' => 'TST',
            'name' => 'Test',
            'phone_code' => '+1',
            'is_active' => 1,
            'sort_order' => 1,
        ]);

        $this->assertIsBool($country->is_active);
        $this->assertTrue($country->is_active);
    }

    public function test_casts_sort_order_as_integer(): void
    {
        $country = Country::create([
            'code' => 'TS',
            'iso3' => 'TST',
            'name' => 'Test',
            'phone_code' => '+1',
            'is_active' => true,
            'sort_order' => 5,
        ]);

        $this->assertIsInt($country->sort_order);
        $this->assertSame(5, $country->sort_order);
    }

    public function test_table_name_is_countries(): void
    {
        $country = new Country;
        $this->assertSame('countries', $country->getTable());
    }
}
