<?php

namespace Modules\Theme\Tests\Unit;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Store\App\Models\Store;
use Modules\Theme\App\Models\StoreThemeSetting;
use Tests\TestCase;

class StoreThemeSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--force' => true]);
    }

    public function test_fillable_attributes(): void
    {
        $setting = new StoreThemeSetting;
        $this->assertEquals(['store_id', 'theme', 'settings'], $setting->getFillable());
    }

    public function test_settings_are_cast_to_array(): void
    {
        $store = Store::create([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TS',
            'is_active' => true,
        ]);

        $setting = StoreThemeSetting::create([
            'store_id' => $store->id,
            'theme' => 'storefront-clasic',
            'settings' => ['custom_css' => 'body { }', 'custom_js' => 'console.log(1);'],
        ]);

        $this->assertIsArray($setting->settings);
        $this->assertSame('body { }', $setting->settings['custom_css']);
        $this->assertSame('console.log(1);', $setting->settings['custom_js']);
    }

    public function test_store_relationship(): void
    {
        $store = Store::create([
            'name' => 'Test Store',
            'domain' => 'test.local',
            'code' => 'TS',
            'is_active' => true,
        ]);

        $setting = StoreThemeSetting::create([
            'store_id' => $store->id,
            'theme' => 'storefront-clasic',
            'settings' => [],
        ]);

        $this->assertNotNull($setting->store);
        $this->assertSame($store->id, $setting->store->id);
    }
}
