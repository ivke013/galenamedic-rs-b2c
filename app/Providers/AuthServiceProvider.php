<?php

namespace App\Providers;

// use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Modules\Customer\App\Models\Customer;
use Modules\Orders\App\Models\Invoice;
use Modules\Orders\App\Models\Order;
use Modules\Orders\App\Models\Shipment;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Customer::class => \Modules\Customer\App\Policies\CustomerPolicy::class,
        Order::class => \Modules\Orders\App\Policies\OrderPolicy::class,
        Invoice::class => \Modules\Orders\App\Policies\InvoicePolicy::class,
        Shipment::class => \Modules\Orders\App\Policies\ShipmentPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        //
    }
}
