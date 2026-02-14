<?php

namespace Modules\Settings\Tests\Unit;

use App\Settings\LocalizationSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Settings\App\Services\LocalizationSettingsService;
use Tests\TestCase;

class LocalizationSettingsServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\LocalizationSettingsSeeder::class);
    }

    public function test_get_settings_returns_localization_settings_instance(): void
    {
        $service = $this->app->make(LocalizationSettingsService::class);
        $settings = $service->getSettings();
        $this->assertInstanceOf(LocalizationSettings::class, $settings);
    }

    public function test_update_saves_admin_default_language(): void
    {
        $service = $this->app->make(LocalizationSettingsService::class);
        $service->update(['admin_default_language' => 'sr']);
        $settings = $service->getSettings();
        $this->assertSame('sr', $settings->admin_default_language);
    }

    public function test_settings_has_admin_default_language_property(): void
    {
        $settings = $this->app->make(LocalizationSettings::class);
        $this->assertNotNull($settings->admin_default_language);
        $this->assertContains($settings->admin_default_language, ['en', 'sr']);
    }
}
