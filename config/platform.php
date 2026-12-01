<?php

return [

    /*
    | The root domain. Campaign storefronts live on {slug}.{root_domain}
    | and the Filament admin on {admin_subdomain}.{root_domain}.
    */
    'root_domain' => env('PLATFORM_ROOT_DOMAIN', 'dq-fundraising.localhost'),

    'admin_subdomain' => env('PLATFORM_ADMIN_SUBDOMAIN', 'admin'),

    'currency' => env('PLATFORM_CURRENCY', 'CAD'),

    'locales' => ['fr', 'en'],

    /*
    | Pre-filled earned percentage for a new organization (still editable per
    | organization and per campaign). Waiting on the owner's answer.
    */
    'default_organization_earned_percentage' => (float) env('PLATFORM_DEFAULT_ORGANIZATION_EARNED_PERCENTAGE', 20),

    'referral' => [
        'cookie' => 'dq_referral',
        'code_length' => 6,
        // No look-alike characters (0/O, 1/I).
        'alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',
    ],

];
