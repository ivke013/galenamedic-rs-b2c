<?php

namespace Modules\Store\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Models\Store;
use Modules\UserManager\App\Models\User;
use Tests\TestCase;

class StoreResolverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
    }

    public function test_resolver_sets_current_store_by_domain(): void
    {
        Store::create([
            'name' => 'Shop EN',
            'domain' => 'shop.local',
            'code' => 'S',
            'locale' => 'en',
            'timezone' => 'UTC',
            'is_active' => true,
        ]);

        $response = $this->get('http://shop.local/');

        $response->assertOk();
        $this->assertNotNull(app('currentStore'));
        $this->assertSame('shop.local', app('currentStore')->domain);
        $this->assertSame('en', app()->getLocale());
    }

    public function test_resolver_fallback_to_default_store_when_domain_not_matched(): void
    {
        Store::create([
            'name' => 'Default',
            'domain' => 'default.local',
            'code' => 'D',
            'locale' => 'sr',
            'timezone' => 'Europe/Belgrade',
            'is_active' => true,
            'is_default' => true,
        ]);

        $response = $this->get('http://unknown.local/');

        $response->assertOk();
        $this->assertNotNull(app('currentStore'));
        $this->assertSame('default.local', app('currentStore')->domain);
    }

    public function test_resolver_aborts_503_when_no_store_exists(): void
    {
        $response = $this->get('http://anything.local/');

        $response->assertStatus(503);
    }

    public function test_resolver_normalizes_www_from_host(): void
    {
        Store::create([
            'name' => 'Shop',
            'domain' => 'shop.local',
            'code' => 'S',
            'locale' => 'en',
            'timezone' => 'UTC',
            'is_active' => true,
        ]);

        $this->get('http://www.shop.local/');

        $this->assertNotNull(app('currentStore'));
        $this->assertSame('shop.local', app('currentStore')->domain);
    }
}
