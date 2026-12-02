<?php

/*
| Labels for the backed enums in app/Enums (each enum's label() reads from here).
*/

return [
    'gender' => [
        'male' => 'Male',
        'female' => 'Female',
    ],

    'component_group' => [
        'red_cells' => 'Red cells / whole blood',
        'plasma' => 'Plasma / platelets',
    ],

    'blood_drive_status' => [
        'planned' => 'Planned',
        'active' => 'Active',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ],

    'appointment_status' => [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'no_show' => 'No-show',
    ],

    'donation_type' => [
        'whole_blood' => 'Whole blood',
        'plasma' => 'Plasma',
        'platelets' => 'Platelets',
    ],

    'donation_status' => [
        'collected' => 'Collected',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
    ],

    'screening_result' => [
        'passed' => 'Passed',
        'failed' => 'Failed',
    ],

    'blood_component' => [
        'whole_blood' => 'Whole blood',
        'red_cells' => 'Red cells',
        'plasma' => 'Plasma',
        'platelets' => 'Platelets',
    ],

    'blood_unit_status' => [
        'available' => 'Available',
        'reserved' => 'Reserved',
        'issued' => 'Issued',
        'expired' => 'Expired',
        'discarded' => 'Discarded',
    ],

    'request_urgency' => [
        'normal' => 'Normal',
        'urgent' => 'Urgent',
        'emergency' => 'Emergency',
    ],

    'blood_request_status' => [
        'pending' => 'Pending',
        'approved' => 'Approved',
        'partially_fulfilled' => 'Partially fulfilled',
        'fulfilled' => 'Fulfilled',
        'rejected' => 'Rejected',
        'cancelled' => 'Cancelled',
    ],
];
