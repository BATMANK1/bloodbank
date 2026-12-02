<?php

return [
    'title' => 'Blood drives',
    'create_title' => 'Plan a blood drive',
    'edit_title' => 'Edit blood drive',
    'list_caption' => 'Blood drives with their booked places',
    'new' => 'Plan a blood drive',
    'search_placeholder' => 'Title, location or city',
    'empty' => 'No blood drives match your search.',
    'any_city' => 'Any city',
    'any_status' => 'Any status',
    'when' => 'When',
    'booked' => 'Booked',
    'booked_of' => ':booked of :capacity places booked',
    'full' => 'Full',
    'active_now' => 'Active now',
    'places_left' => ':count places left',
    'created_by' => 'Planned by',
    'appointments' => 'Appointments at this drive',
    'appointments_caption' => 'Donor appointments booked at this blood drive',
    'no_appointments' => 'No appointments have been booked at this drive yet.',

    'fields' => [
        'title' => 'Title',
        'location' => 'Location',
        'city' => 'City',
        'starts_at' => 'Starts at',
        'ends_at' => 'Ends at',
        'capacity' => 'Capacity (donors)',
        'description' => 'Description',
        'status' => 'Status',
    ],

    'appointment_fields' => [
        'donor' => 'Donor',
        'scheduled_at' => 'Time',
        'status' => 'Status',
    ],

    'capacity_help' => 'How many donors can book. It cannot be lower than the places already booked.',
    'cancel' => 'Cancel drive',
    'cancel_confirm' => 'Cancel :title? Its pending and confirmed appointments will be cancelled too.',
    'cancelled_note' => 'The blood drive was cancelled.',

    'created' => 'The blood drive :title has been planned.',
    'updated' => 'The blood drive :title has been updated.',
    'cancelled' => 'The blood drive :title has been cancelled (:count appointments cancelled).',
];
