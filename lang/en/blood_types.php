<?php

return [
    'title' => 'Blood types and compatibility',
    'types_title' => 'Blood types',
    'types_caption' => 'The 8 blood types with their ABO group, Rh factor and number of donors',
    'code' => 'Type',
    'abo_group' => 'ABO group',
    'rh_factor' => 'Rh factor',
    'rh_positive' => 'Positive (+)',
    'rh_negative' => 'Negative (−)',
    'donors' => 'Donors',
    'matrix_title' => [
        'red_cells' => 'Red cells and whole blood',
        'plasma' => 'Plasma and platelets',
    ],
    'matrix_intro' => [
        'red_cells' => 'O− can be given to everyone; AB+ can receive from everyone.',
        'plasma' => 'The rule is reversed: AB plasma can be given to everyone. The Rh factor does not matter.',
    ],
    'matrix_caption' => ':group: rows are the donor type, columns the recipient type',
    'donor_recipient' => 'Donor ↓ / Recipient →',
    'compatible' => 'Compatible',
    'not_compatible' => 'Not compatible',
];
