<?php

namespace Modules\Core\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Core\App\Entities\Country;
use Modules\Core\Database\Seeders\CountriesSeeder;
use Tests\TestCase;

class CountriesSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_countries(): void
    {
        $this->seed(CountriesSeeder::class);

        $count = Country::count();
        $this->assertGreaterThan(50, $count);
    }

    public function test_serbia_is_first_by_sort_order(): void
    {
        $this->seed(CountriesSeeder::class);

        $first = Country::sorted()->first();
        $this->assertNotNull($first);
        $this->assertSame('RS', $first->code);
        $this->assertSame('Srbija', $first->name);
    }

    public function test_major_countries_exist(): void
    {
        $this->seed(CountriesSeeder::class);

        $codes = Country::pluck('code')->toArray();
        $this->assertContains('RS', $codes);
        $this->assertContains('HR', $codes);
        $this->assertContains('DE', $codes);
        $this->assertContains('FR', $codes);
        $this->assertContains('GB', $codes);
        $this->assertContains('US', $codes);
        $this->assertContains('CN', $codes);
        $this->assertContains('JP', $codes);
        $this->assertContains('AU', $codes);
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(CountriesSeeder::class);
        $countAfterFirst = Country::count();

        $this->seed(CountriesSeeder::class);
        $countAfterSecond = Country::count();

        $this->assertSame($countAfterFirst, $countAfterSecond);
    }

    public function test_serbia_has_correct_data(): void
    {
        $this->seed(CountriesSeeder::class);

        $rs = Country::where('code', 'RS')->first();
        $this->assertNotNull($rs);
        $this->assertSame('SRB', $rs->iso3);
        $this->assertSame('Srbija', $rs->name);
        $this->assertSame('+381', $rs->phone_code);
        $this->assertTrue($rs->is_active);
    }
}
