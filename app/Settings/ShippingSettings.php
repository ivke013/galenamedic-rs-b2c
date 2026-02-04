<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * ShippingSettings - Shipping opcije i default metode
 * 
 * @package App\Settings
 */
class ShippingSettings extends Settings
{
    public string $default_shipping_method;
    public int $flat_rate_cost;
    public int $free_shipping_minimum;
    public bool $courier_api_enabled;
    public string $courier_api_endpoint;
    public string $courier_api_key;

    public static function group(): string
    {
        return 'shipping';
    }
}
