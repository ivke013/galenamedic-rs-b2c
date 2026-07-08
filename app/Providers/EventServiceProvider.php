<?php

namespace App\Providers;

use App\Events\Orders\InvoiceSent;
use App\Events\Orders\OrderCancelled;
use App\Events\Orders\OrderPlaced;
use App\Events\Orders\OrderStatusChanged;
use App\Events\Orders\ShipmentCreated;
use App\Events\Orders\ShipmentShipped;
use App\Events\Orders\ShipmentTrackingUpdated;
use App\Events\Payments\PaymentPaid;
use App\Events\Payments\PaymentRefunded;
use App\Listeners\GenerateDownloadTokensOnPaymentPaid;
use App\Listeners\LogEmailVerified;
use App\Listeners\LogFailedLogin;
use App\Listeners\RemoveUserSessionOnLogout;
use App\Listeners\SendRegistrationWelcomeEmail;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use Modules\Catalog\App\Events\ProductQuestionSubmitted;
use Modules\Catalog\App\Listeners\NotifyNewProductQuestion;
use Modules\Orders\App\Listeners\SendInvoiceEmailListener;
use Modules\Orders\App\Listeners\SendOrderCancelledEmailListener;
use Modules\Orders\App\Listeners\SendOrderConfirmationOnOrderPlaced;
use Modules\Orders\App\Listeners\SendOrderStatusEmailOnStatusChange;
use Modules\Orders\App\Listeners\SendPaymentReceivedEmailListener;
use Modules\Orders\App\Listeners\SendShipmentCreatedEmailListener;
use Modules\Orders\App\Listeners\SendShipmentTrackingEmailListener;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        Registered::class => [
            SendEmailVerificationNotification::class,
            SendRegistrationWelcomeEmail::class,
        ],
        Failed::class => [
            LogFailedLogin::class,
        ],
        Logout::class => [
            RemoveUserSessionOnLogout::class,
        ],
        Verified::class => [
            LogEmailVerified::class,
        ],
        PaymentPaid::class => [
            GenerateDownloadTokensOnPaymentPaid::class,
        ],
        ProductQuestionSubmitted::class => [
            NotifyNewProductQuestion::class,
        ],
        OrderPlaced::class => [
            SendOrderConfirmationOnOrderPlaced::class,
            \Modules\Inventory\App\Listeners\ReserveStockOnOrderPlaced::class,
        ],
        OrderStatusChanged::class => [
            SendOrderStatusEmailOnStatusChange::class,
        ],
        OrderCancelled::class => [
            SendOrderCancelledEmailListener::class,
            \Modules\Inventory\App\Listeners\ReleaseReservationsOnOrderCancelled::class,
        ],
        InvoiceSent::class => [
            SendInvoiceEmailListener::class,
        ],
        ShipmentCreated::class => [
            SendShipmentCreatedEmailListener::class,
        ],
        ShipmentShipped::class => [
            \Modules\Inventory\App\Listeners\ConsumeReservationsOnShipmentShipped::class,
        ],
        ShipmentTrackingUpdated::class => [
            SendShipmentTrackingEmailListener::class,
        ],
        PaymentPaid::class => [
            GenerateDownloadTokensOnPaymentPaid::class,
            SendPaymentReceivedEmailListener::class,
        ],
        PaymentRefunded::class => [
            \Modules\Inventory\App\Listeners\ReturnStockOnPaymentRefunded::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
