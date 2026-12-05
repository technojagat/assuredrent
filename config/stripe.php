<?php

return [
    'public'         => env('STRIPE_PUBLIC_KEY'),
    'secret'         => env('STRIPE_SECRET_KEY'),
    'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    'currency'       => strtolower(env('STRIPE_CURRENCY', 'cad')),
    // $5.00 in cents
    'amount_cents'   => (int) env('BACKGROUND_CHECK_AMOUNT_CENTS', 500),
];
