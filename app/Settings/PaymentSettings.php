<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * PaymentSettings - Payment gateway konfiguracije (Stripe keys, PayPal, itd.)
 * 
 * @package App\Settings
 */
class PaymentSettings extends Settings
{
    public bool $stripe_enabled;
    public string $stripe_public_key;
    public string $stripe_secret_key;
    public bool $paypal_enabled;
    public string $paypal_client_id;
    public string $paypal_secret;
    public bool $cash_on_delivery_enabled;

    public static function group(): string
    {
        return 'payments';
    }
}
