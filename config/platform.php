<?php

return [

    /*
    | The root domain. The public site (home, /campagne/{slug},
    | /en/campaign/{slug}) lives on it and the Filament admin on
    | {admin_subdomain}.{root_domain}.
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

    /*
    | Who is told about a new campaign request from the public site. Leads
    | aren't tied to a store, so when this is empty the notice goes to
    | every Super Admin.
    */
    'leads_notification_email' => env('PLATFORM_LEADS_NOTIFICATION_EMAIL'),

    // Order numbers ("DQ-7K3M9P") avoid look-alike characters (0/O, 1/I).
    'order_number_alphabet' => 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789',

];
