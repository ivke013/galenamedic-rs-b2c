<?php

namespace Modules\Settings\Tests\Unit;

use App\Settings\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Settings\App\Services\StoreSettingsService;
use Modules\Settings\Database\Seeders\SettingsDefaultsSeeder;
use Tests\TestCase;

class StoreSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsDefaultsSeeder::class);
    }

    public function test_get_settings_returns_store_settings_instance(): void
    {
        $service = $this->app->make(StoreSettingsService::class);
        $settings = $service->getSettings();

        $this->assertInstanceOf(StoreSettings::class, $settings);
    }

    public function test_update_persists_valid_data(): void
    {
        $service = $this->app->make(StoreSettingsService::class);
        $data = [
            'store_name' => 'Test Store',
            'store_email' => 'store@example.com',
            'store_address' => '123 Main St',
            'store_phone' => '+381111234567',
            'currency' => 'RSD',
            'currency_symbol' => 'RSD',
            'tax_rate' => 20,
        ];

        $service->update($data);

        $settings = $service->getSettings();
        $this->assertSame('Test Store', $settings->store_name);
        $this->assertSame('store@example.com', $settings->store_email);
        $this->assertSame(20, $settings->tax_rate);
    }
}
