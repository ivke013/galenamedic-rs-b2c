<?php

return [
    'name' => 'Customer',
    'description' => 'Customer management module',

    'require_email_confirmation' => env('CUSTOMER_REQUIRE_EMAIL_CONFIRMATION', true),
    'require_terms' => env('CUSTOMER_REQUIRE_TERMS', true),
];
