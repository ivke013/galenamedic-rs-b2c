<?php

namespace Modules\Core\App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Core shared module – entities (Currency, Country) used across other modules.
 */
class CoreServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Core';

    protected string $moduleNameLower = 'core';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'Database/migrations'));
    }

    public function register(): void
    {
        //
    }
}
