<?php

/*
| Module names and the meaning of each permission (SPEC §3), shown on the
| role edit page. "donors.view" is found at descriptions.donors.view.
*/

return [
    'modules' => [
        'dashboard' => 'Dashboard',
        'users' => 'Users',
        'roles' => 'Roles',
        'hospitals' => 'Hospitals',
        'drives' => 'Blood drives',
        'donors' => 'Donors',
        'appointments' => 'Appointments',
        'donations' => 'Donations',
        'screenings' => 'Screenings',
        'inventory' => 'Inventory',
        'requests' => 'Hospital requests',
        'reports' => 'Reports',
        'webservices' => 'Web services',
        'profile' => 'Profile',
    ],

    'descriptions' => [
        'dashboard' => ['view' => 'See own role\'s dashboard'],
        'users' => ['manage' => 'Create, edit and deactivate staff and donor accounts'],
        'roles' => ['manage' => 'Create roles and edit their permissions'],
        'hospitals' => [
            'view' => 'List hospitals',
            'manage' => 'Create, edit and delete hospitals',
        ],
        'drives' => [
            'view' => 'See blood drives (campaigns)',
            'manage' => 'Create, edit and cancel blood drives',
        ],
        'donors' => [
            'view' => 'List and view any donor',
            'create' => 'Register a walk-in donor',
            'update' => 'Edit donor profile and set deferrals',
            'delete' => 'Soft-delete a donor',
        ],
        'appointments' => [
            'view-all' => 'See all appointments',
            'manage' => 'Confirm, cancel and mark no-show',
            'book-own' => 'Book and cancel own appointments',
        ],
        'donations' => [
            'view-all' => 'See all donations',
            'record' => 'Record a donation',
            'view-own' => 'See own donation history',
        ],
        'screenings' => ['record' => 'Enter lab screening results'],
        'inventory' => [
            'view' => 'See blood units and stock',
            'manage' => 'Discard units and edit storage location',
        ],
        'requests' => [
            'view' => 'See hospital blood requests',
            'create' => 'Create a hospital request',
            'approve' => 'Approve or reject a request',
            'fulfil' => 'Issue units to a request',
        ],
        'reports' => [
            'view' => 'Reports page',
            'export' => 'Export reports to CSV',
        ],
        'webservices' => ['demo' => 'REST vs SOAP demo page'],
        'profile' => ['manage-own' => 'Edit own profile, password, API tokens, Telegram link'],
    ],
];
