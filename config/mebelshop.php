<?php

return [
    'payment_driver' => env('PAYMENT_DRIVER', 'fake'),
    'delivery_driver' => env('DELIVERY_DRIVER', 'fake'),
    'notification_driver' => env('NOTIFICATION_DRIVER', 'log'),
    'fake_error_mode' => filter_var(env('FAKE_SERVICES_ERROR_MODE', false), FILTER_VALIDATE_BOOLEAN),
    'fake_delay_enabled' => filter_var(env('FAKE_SERVICES_DELAY_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    'fake_delay_min_ms' => (int) env('FAKE_SERVICES_DELAY_MIN_MS', 1000),
    'fake_delay_max_ms' => (int) env('FAKE_SERVICES_DELAY_MAX_MS', 2000),
    'order_payment_timeout_min' => (int) env('ORDER_PAYMENT_TIMEOUT_MIN', 30),
    'fake_3ds_code' => '1234',
    'fake_3ds_max_attempts' => 3,
    'free_delivery_default_threshold' => 150000.00,
];
