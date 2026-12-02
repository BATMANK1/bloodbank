<?php

/*
|--------------------------------------------------------------------------
| Role → permission matrix (SPEC §3)
|--------------------------------------------------------------------------
|
| This file is the single source of truth for the built-in roles. The
| RolesAndPermissionsSeeder reads it and creates every permission and role.
| Admin gets its permissions from this matrix too: there is no super-admin
| bypass. Admins can add more roles later in the Roles & Permissions page.
|
| The part before the dot ("donors" in "donors.view") is the module, used to
| group the checkboxes on the role edit page.
|
*/

return [

    /** Built-in roles. Registration always gives the default role. */
    'roles' => ['admin', 'technician', 'donor'],

    'default_role' => 'donor',

    /** Roles that cannot be deleted from the UI. */
    'protected_roles' => ['admin', 'technician', 'donor'],

    /** @var array<string, list<string>> permission => roles that have it */
    'matrix' => [
        'dashboard.view' => ['admin', 'technician', 'donor'],
        'users.manage' => ['admin'],
        'roles.manage' => ['admin'],
        'hospitals.view' => ['admin', 'technician'],
        'hospitals.manage' => ['admin'],
        'drives.view' => ['admin', 'technician', 'donor'],
        'drives.manage' => ['admin'],
        'donors.view' => ['admin', 'technician'],
        'donors.create' => ['admin', 'technician'],
        'donors.update' => ['admin', 'technician'],
        'donors.delete' => ['admin'],
        'appointments.view-all' => ['admin', 'technician'],
        'appointments.manage' => ['admin', 'technician'],
        'appointments.book-own' => ['donor'],
        'donations.view-all' => ['admin', 'technician'],
        'donations.record' => ['admin', 'technician'],
        'donations.view-own' => ['donor'],
        'screenings.record' => ['admin', 'technician'],
        'inventory.view' => ['admin', 'technician'],
        'inventory.manage' => ['admin', 'technician'],
        'requests.view' => ['admin', 'technician'],
        'requests.create' => ['admin', 'technician'],
        'requests.approve' => ['admin'],
        'requests.fulfil' => ['admin', 'technician'],
        'reports.view' => ['admin', 'technician'],
        'reports.export' => ['admin'],
        'webservices.demo' => ['admin', 'technician'],
        'profile.manage-own' => ['admin', 'technician', 'donor'],
    ],

];
