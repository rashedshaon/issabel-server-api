<?php

return [
    'default_url' => env('WEBHOOK_DEFAULT_URL'),
    'secret' => env('WEBHOOK_SECRET'),
    'timeout' => (int) env('WEBHOOK_TIMEOUT_SECONDS', 10),
    'max_attempts' => (int) env('WEBHOOK_MAX_ATTEMPTS', 5),
    'retry_delay' => (int) env('WEBHOOK_RETRY_DELAY_SECONDS', 30),
    'allow_private_networks' => env('WEBHOOK_ALLOW_PRIVATE_NETWORKS', false),
];
