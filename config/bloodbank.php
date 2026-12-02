<?php

/*
|--------------------------------------------------------------------------
| Blood bank business rules (SPEC §5)
|--------------------------------------------------------------------------
|
| Every number the services use lives here, so a rule can be changed without
| touching code. These are demo defaults for a student project, not medical
| guidance.
|
*/

return [

    'eligibility' => [
        'min_age' => 18,
        'max_age' => 65,
        'min_weight_kg' => 50,
    ],

    /** Minimum hemoglobin (g/dL) at donation time, by gender. */
    'min_hemoglobin' => [
        'female' => 12.5,
        'male' => 13.0,
    ],

    /** Days between donations, by the type of the previous donation. */
    'donation_interval_days' => [
        'whole_blood' => 90,
        'plasma' => 28,
        'platelets' => 7,
    ],

    /** Days a unit can be stored, by component. */
    'shelf_life_days' => [
        'whole_blood' => 35,
        'red_cells' => 42,
        'platelets' => 5,
        'plasma' => 365,
    ],

    /** How long a donor is deferred, in days. */
    'deferral_days' => [
        'low_hemoglobin' => 30,
        'screening_failed' => 365,
    ],

    /** A blood type + component with fewer available units than this is "low stock". */
    'low_stock_threshold' => 5,

    /** Role whose users get the daily low-stock summary (SPEC §5: admins). */
    'low_stock_notify_role' => 'admin',

    /** "Expiring soon" window used on dashboards and the inventory filter. */
    'expiring_soon_days' => 7,

    /** Usual collected volume by donation type (ml). */
    'default_volume_ml' => [
        'whole_blood' => 450,
        'plasma' => 600,
        'platelets' => 250,
    ],

    /** Volume of each component when a whole-blood donation is separated (ml). */
    'component_volume_ml' => [
        'whole_blood' => 450,
        'red_cells' => 280,
        'plasma' => 220,
        'platelets' => 50,
    ],

    /** Cities offered in forms and used by the seeders. */
    'cities' => ['Yanbu', 'Jeddah', 'Riyadh', 'Madinah', 'Makkah', 'Dammam', 'Taif', 'Tabuk', 'Abha'],

    /** Languages of the interface: code => name written in that language. */
    'locales' => [
        'en' => 'English',
        'ar' => 'العربية',
    ],

    /** Sanctum token used by the local MCP server (php artisan mcp:start bloodbank), see docs/MCP.md. */
    'mcp_token' => env('BLOODBANK_MCP_TOKEN'),

];
