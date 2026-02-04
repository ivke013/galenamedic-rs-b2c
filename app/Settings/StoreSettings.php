<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * StoreSettings - Store name, email, address, currency, tax settings
 * 
 * @package App\Settings
 */
class StoreSettings extends Settings
{
    public string $store_name;
    public string $store_email;
    public string $store_address;
    public string $store_phone;
    public string $currency;
    public string $currency_symbol;
    public int $tax_rate;

    public static function group(): string
    {
        return 'store';
    }
}
