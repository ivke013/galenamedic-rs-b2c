<?php

namespace PanCode\UserManager;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as BaseRouteServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends BaseRouteServiceProvider
{
    public function boot(): void
    {
        parent::boot();
    }

    public function map(): void
    {
        $this->mapWebRoutes();
    }

    protected function mapWebRoutes(): void
    {
        $prefix = config('usermanager.route_prefix', 'admin');

        Route::middleware(['web', 'auth'])
            ->prefix($prefix)
            ->group(__DIR__ . '/../routes/web.php');
    }
}
