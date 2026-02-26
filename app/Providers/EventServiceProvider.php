<?php

namespace App\Providers;

use App\Events\Payments\PaymentPaid;
use App\Listeners\GenerateDownloadTokensOnPaymentPaid;
use Modules\Catalog\App\Events\ProductQuestionSubmitted;
use Modules\Catalog\App\Listeners\NotifyNewProductQuestion;
use App\Listeners\LogEmailVerified;
use App\Listeners\LogFailedLogin;
use App\Listeners\RemoveUserSessionOnLogout;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;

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
