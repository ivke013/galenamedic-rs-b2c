<?php

namespace PanCode\UserProfile;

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
        $prefix = config('userprofile.route_prefix', 'admin');
        $namePrefix = config('userprofile.route_name_prefix', 'admin.user-profile.');

        Route::middleware(['web', 'auth'])
            ->prefix($prefix)
            ->name($namePrefix)
            ->group(__DIR__ . '/../routes/web.php');
    }
}
