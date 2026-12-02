<?php

return [
    'title' => 'Reports',
    'from' => 'From',
    'to' => 'To',
    'apply' => 'Show',
    'last_30_days' => 'Last 30 days',
    'period' => ':from to :to',
    'print' => 'Print',
    'export_csv' => 'Export CSV',
    'empty' => 'No data for this period.',

    'tables' => [
        'donations' => [
            'title' => 'Donations by blood type',
            'help' => 'All recorded donations in the period, by the donor\'s blood type and the type of donation.',
        ],
        'units' => [
            'title' => 'Units collected, issued, expired and discarded',
            'help' => 'Wastage = (expired + discarded) ÷ collected in the period.',
        ],
        'requests' => [
            'title' => 'Request fulfilment',
            'help' => 'Requests created in the period. Fulfilment rate = fulfilled ÷ requests that were not rejected or cancelled.',
        ],
        'top_donors' => [
            'title' => 'Top donors',
            'help' => 'The ten donors with the most approved donations in the period.',
        ],
    ],

    'columns' => [
        'blood_type' => 'Blood type',
        'total' => 'Total',
        'component' => 'Component',
        'collected' => 'Collected',
        'issued' => 'Issued',
        'expired' => 'Expired',
        'discarded' => 'Discarded',
        'wastage' => 'Wastage (%)',
        'urgency' => 'Urgency',
        'requests' => 'Requests',
        'fulfilled' => 'Fulfilled',
        'partially' => 'Partly fulfilled',
        'rejected_cancelled' => 'Rejected or cancelled',
        'rate' => 'Fulfilment rate (%)',
        'avg_hours' => 'Average hours to fulfil',
        'rank' => 'Rank',
        'donor_code' => 'Donor code',
        'name' => 'Name',
        'donations' => 'Approved donations',
        'volume' => 'Volume (ml)',
    ],
];
