<?php

namespace Modules\Core\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\App\Entities\Currency;
use Modules\Core\Database\Seeders\CurrenciesSeeder;
use Tests\TestCase;

class CurrenciesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_currencies(): void
    {
        $this->seed(CurrenciesSeeder::class);

        $count = Currency::count();
        $this->assertGreaterThan(40, $count);
    }

    public function test_rsd_is_first_by_sort_order(): void
    {
        $this->seed(CurrenciesSeeder::class);

        $first = Currency::sorted()->first();
        $this->assertNotNull($first);
        $this->assertSame('RSD', $first->code);
    }

    public function test_major_currencies_exist(): void
    {
        $this->seed(CurrenciesSeeder::class);

        $codes = Currency::pluck('code')->toArray();
        $this->assertContains('RSD', $codes);
        $this->assertContains('EUR', $codes);
        $this->assertContains('USD', $codes);
        $this->assertContains('GBP', $codes);
        $this->assertContains('CHF', $codes);
        $this->assertContains('JPY', $codes);
        $this->assertContains('CAD', $codes);
        $this->assertContains('CNY', $codes);
        $this->assertContains('AUD', $codes);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(CurrenciesSeeder::class);
        $countAfterFirst = Currency::count();

        $this->seed(CurrenciesSeeder::class);
        $countAfterSecond = Currency::count();

        $this->assertSame($countAfterFirst, $countAfterSecond);
    }

    public function test_rsd_has_correct_data(): void
    {
        $this->seed(CurrenciesSeeder::class);

        $rsd = Currency::where('code', 'RSD')->first();
        $this->assertNotNull($rsd);
        $this->assertSame('Srpski dinar', $rsd->name);
        $this->assertSame('дин', $rsd->symbol);
        $this->assertSame(2, $rsd->decimal_places);
        $this->assertTrue($rsd->is_active);
    }
}
