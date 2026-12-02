<?php

/*
| Labels for the backed enums in app/Enums (each enum's label() reads from here).
*/

return [
    'gender' => [
        'male' => 'ذكر',
        'female' => 'أنثى',
    ],

    'component_group' => [
        'red_cells' => 'كريات حمراء / دم كامل',
        'plasma' => 'بلازما / صفائح',
    ],

    'blood_drive_status' => [
        'planned' => 'مخطط لها',
        'active' => 'نشطة',
        'completed' => 'منتهية',
        'cancelled' => 'ملغاة',
    ],

    'appointment_status' => [
        'pending' => 'معلّق',
        'confirmed' => 'مؤكد',
        'completed' => 'مكتمل',
        'cancelled' => 'ملغى',
        'no_show' => 'لم يحضر',
    ],

    'donation_type' => [
        'whole_blood' => 'دم كامل',
        'plasma' => 'بلازما',
        'platelets' => 'صفائح دموية',
    ],

    'donation_status' => [
        'collected' => 'تم الجمع',
        'approved' => 'معتمد',
        'rejected' => 'مرفوض',
    ],

    'screening_result' => [
        'passed' => 'ناجح',
        'failed' => 'راسب',
    ],

    'blood_component' => [
        'whole_blood' => 'دم كامل',
        'red_cells' => 'كريات حمراء',
        'plasma' => 'بلازما',
        'platelets' => 'صفائح دموية',
    ],

    'blood_unit_status' => [
        'available' => 'متاحة',
        'reserved' => 'محجوزة',
        'issued' => 'مصروفة',
        'expired' => 'منتهية الصلاحية',
        'discarded' => 'متلفة',
    ],

    'request_urgency' => [
        'normal' => 'عادي',
        'urgent' => 'عاجل',
        'emergency' => 'طارئ',
    ],

    'blood_request_status' => [
        'pending' => 'معلّق',
        'approved' => 'معتمد',
        'partially_fulfilled' => 'منفّذ جزئيًا',
        'fulfilled' => 'منفّذ',
        'rejected' => 'مرفوض',
        'cancelled' => 'ملغى',
    ],
];
