<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Platform application fee
    |--------------------------------------------------------------------------
    |
    | The percentage of each donation the platform keeps when routing funds to a
    | tenant's connected Stripe account (destination charges). 0 = full pass
    | through (the tenant receives the entire gift). Only applied when the tenant
    | has completed Stripe Connect onboarding.
    |
    */

    'platform_fee_percent' => (float) env('DONATION_PLATFORM_FEE_PERCENT', 0),

];
