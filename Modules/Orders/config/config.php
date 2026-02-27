<?php

return [
    'name' => 'Orders',
    'emails' => [
        'order_confirmation' => true,
        'order_status_change' => true,
        'order_status_change_statuses' => ['processing', 'shipped', 'delivered'],
        'order_cancelled' => true,
        'invoice_sent' => true,
        'shipment_created' => true,
        'shipment_tracking_updated' => false,
        'payment_received' => false,
    ],
];
