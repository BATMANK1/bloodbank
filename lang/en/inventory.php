<?php

return [
    'title' => 'Inventory',
    'stock_title' => 'Stock summary',
    'list_caption' => 'Blood units, earliest expiry first',
    'empty' => 'No units match these filters.',
    'search_placeholder' => 'Unit number',
    'any_blood_type' => 'Any blood type',
    'any_component' => 'Any component',
    'any_status' => 'Any status',
    'expiring' => 'Expiring',
    'any_time' => 'Any time',
    'within_days' => 'Within :days days',
    'expiring_soon' => 'Expires soon',

    'fields' => [
        'unit_number' => 'Unit number',
        'blood_type' => 'Blood type',
        'component' => 'Component',
        'volume_ml' => 'Volume',
        'collected_at' => 'Collected',
        'expires_at' => 'Expires',
        'status' => 'Status',
        'storage_location' => 'Storage location',
        'donation' => 'Donation',
        'donor_code' => 'Donor code',
        'request' => 'Issued to request',
        'discard_reason' => 'Reason for discarding',
    ],

    'details' => 'Unit details',
    'history_title' => 'Status history',
    'history' => [
        'collected' => 'Blood collected',
        'available' => 'Screening passed, unit added to stock',
        'issued' => 'Issued to request :request',
        'discarded' => 'Discarded: :reason',
        'expired' => 'Expired',
    ],
    'discard' => 'Discard unit',
    'discard_confirm' => 'Discard unit :number? This can\'t be undone.',
    'save_storage' => 'Save location',

    'stock_caption' => 'Available units by blood type and component',
    'stock_intro' => 'Counts only available units that have not expired. Fewer than :threshold units is low stock.',
    'low' => 'Low stock',
    'low_count' => ':count (low)',
    'view_units' => 'See the units',

    'discarded' => 'Unit :number has been discarded.',
    'storage_updated' => 'The storage location has been saved.',
    'expired_count' => ':count units marked as expired.',

    'errors' => [
        'final' => 'This unit is already issued, expired or discarded.',
    ],
];
