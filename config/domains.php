<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Custom Domain Connection
    |--------------------------------------------------------------------------
    |
    | Settings for the tenant "Connect your domain" flow. Tenants point their
    | own domain (e.g. donate.acme.org) at the platform. `cname_target` is the
    | host they CNAME to; `ip` is the A record for apex domains. `verification`
    | is the TXT-record prefix we ask them to add to prove ownership.
    |
    */

    'cname_target' => env('CUSTOM_DOMAIN_CNAME', 'connect.'.(explode(':', (string) env('CENTRAL_DOMAIN', 'localhost'))[0])),

    'ip' => env('CUSTOM_DOMAIN_IP', '203.0.113.10'),

    'verification_prefix' => env('CUSTOM_DOMAIN_VERIFY_PREFIX', '_bloom-verify'),

    /*
    | When true, ownership verification is short-circuited to success without a
    | real DNS lookup — useful for local development and automated tests where
    | you can't publish real records. Set CUSTOM_DOMAIN_SIMULATE=false in
    | production so the actual TXT record is checked.
    */
    'simulate' => (bool) env('CUSTOM_DOMAIN_SIMULATE', env('APP_ENV') !== 'production'),

];
