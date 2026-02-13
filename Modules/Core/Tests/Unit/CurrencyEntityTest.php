<?php

namespace Modules\Core\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\App\Entities\Currency;
use Tests\TestCase;

class CurrencyEntityTest extends TestCase
{
    use RefreshDatabase;

    public function test_scope_active_filters_active_currencies(): void
    {
        Currency::create(['code' => 'RSD', 'name' => 'Dinar', 'symbol' => 'дин', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 1]);
        Currency::create(['code' => 'XXX', 'name' => 'Test', 'symbol' => 'X', 'decimal_places' => 2, 'is_active' => false, 'sort_order' => 99]);

        $active = Currency::active()->get();

        $this->assertCount(1, $active);
        $this->assertTrue($active->first()->is_active);
        $this->assertSame('RSD', $active->first()->code);
    }

    public function test_scope_sorted_orders_by_sort_order_then_name(): void
    {
        Currency::create(['code' => 'Z', 'name' => 'Z', 'symbol' => 'Z', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 10]);
        Currency::create(['code' => 'A', 'name' => 'A', 'symbol' => 'A', 'decimal_places' => 2, 'is_active' => true, 'sort_order' => 1]);

        $sorted = Currency::sorted()->get();

        $this->assertSame('A', $sorted->first()->code);
        $this->assertSame('Z', $sorted->last()->code);
    }

    public function test_fillable_attributes(): void
    {
        $currency = new Currency;
        $expected = ['code', 'name', 'symbol', 'decimal_places', 'is_active', 'sort_order'];

        $this->assertEquals($expected, $currency->getFillable());
    }

    public function test_casts_is_active_as_boolean(): void
    {
        $currency = Currency::create([
            'code' => 'TST',
            'name' => 'Test',
            'symbol' => 'T',
            'decimal_places' => 2,
            'is_active' => 1,
            'sort_order' => 1,
        ]);

        $this->assertIsBool($currency->is_active);
        $this->assertTrue($currency->is_active);
    }

    public function test_casts_decimal_places_as_integer(): void
    {
        $currency = Currency::create([
            'code' => 'TST',
            'name' => 'Test',
            'symbol' => 'T',
            'decimal_places' => 0,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->assertIsInt($currency->decimal_places);
        $this->assertSame(0, $currency->decimal_places);
    }

    public function test_casts_sort_order_as_integer(): void
    {
        $currency = Currency::create([
            'code' => 'TST',
            'name' => 'Test',
            'symbol' => 'T',
            'decimal_places' => 2,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $this->assertIsInt($currency->sort_order);
        $this->assertSame(1, $currency->sort_order);
    }

    public function test_table_name_is_currencies(): void
    {
        $currency = new Currency;
        $this->assertSame('currencies', $currency->getTable());
    }
}
