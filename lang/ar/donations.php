<?php

return [
    'title' => 'Donations',
    'list_caption' => 'Recorded donations, newest first',
    'empty' => 'No donations match these filters.',
    'search_placeholder' => 'Donor name or code',
    'any_status' => 'Any status',
    'any_type' => 'Any type',
    'from' => 'From',
    'to' => 'To',
    'record' => 'Record donation',
    'record_title' => 'Record a donation',
    'show_title' => 'Donation of :date',
    'walk_in' => 'Walk-in',

    'find_donor' => 'Find the donor',
    'find_donor_help' => 'Search by name, national ID or donor code. New donors are registered first under Donors.',
    'no_results' => 'No donor found.',
    'select' => 'Select',
    'from_appointment' => 'From the appointment on :date.',
    'appointment_not_confirmed' => 'This appointment is not confirmed, so a donation can\'t be recorded for it. Confirm it first, or record the donation as a walk-in.',
    'change_donor' => 'Choose another donor',
    'vitals' => 'Vitals',
    'volume_help' => 'Leave empty to use the usual volume for the donation type.',

    'refused_title' => 'The donation was refused',
    'refused_deferred' => 'The donor has been deferred because of low hemoglobin.',
    'deferral_low_hemoglobin' => 'Low hemoglobin at donation',

    'fields' => [
        'donor_id' => 'Donor',
        'appointment_id' => 'Appointment',
        'donor' => 'Donor',
        'donated_at' => 'Date',
        'donation_type' => 'Donation type',
        'volume_ml' => 'Volume (ml)',
        'hemoglobin' => 'Hemoglobin (g/dL)',
        'systolic' => 'Systolic pressure (mmHg)',
        'diastolic' => 'Diastolic pressure (mmHg)',
        'pulse' => 'Pulse (bpm)',
        'temperature' => 'Temperature (°C)',
        'weight_kg' => 'Weight today (kg)',
        'status' => 'Status',
        'notes' => 'Notes',
        'technician' => 'Recorded by',
        'screening' => 'Screening',
    ],

    'units' => 'Blood units made from this donation',
    'units_caption' => 'Units from this donation',
    'no_units' => 'No units (yet).',
    'awaiting_screening' => 'Waiting for screening',
    'enter_screening' => 'Enter screening results',

    'recorded' => 'The donation of :code has been recorded. It now waits for screening.',

    'errors' => [
        'appointment_not_usable' => 'This appointment can\'t be used: it must belong to the donor, be confirmed and have no donation yet.',
    ],

    'my_title' => 'My donations',
    'my_caption' => 'Your donations, newest first',
    'my_empty' => 'You have not donated yet. Book an appointment to give blood!',
    'thank_you' => 'Thank you! Every donation can help save up to three lives.',
    'status_for_donor' => [
        'collected' => 'Being tested',
        'approved' => 'Approved, thank you!',
        'rejected' => 'Please contact the blood bank',
    ],
];
