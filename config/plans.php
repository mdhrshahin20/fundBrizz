<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stripe Price IDs
    |--------------------------------------------------------------------------
    |
    | Map each seeded plan to a Stripe Price ID. Create the products/prices in
    | your Stripe dashboard and set the matching env vars. Plans without a price
    | id render in the UI but can't be purchased.
    |
    */
    'stripe_prices' => [
        'starter' => env('STRIPE_PRICE_STARTER'),
        'pro' => env('STRIPE_PRICE_PRO'),
        'business' => env('STRIPE_PRICE_BUSINESS'),
    ],
];
