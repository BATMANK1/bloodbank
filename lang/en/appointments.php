<?php

return [
    'title' => 'Appointments',
    'list_caption' => 'Donor appointments',
    'empty' => 'No appointments for these filters.',
    'search_placeholder' => 'Donor name or code',
    'any_status' => 'Any status',
    'date_filter' => 'Exact date',
    'periods' => [
        'today' => 'Today',
        'upcoming' => 'Upcoming',
        'past' => 'Past',
        'all' => 'All',
    ],
    'main_centre' => 'Main centre',

    'fields' => [
        'donor' => 'Donor',
        'scheduled_at' => 'Date and time',
        'place' => 'Place',
        'status' => 'Status',
        'notes' => 'Notes',
    ],

    'confirm' => 'Confirm',
    'cancel' => 'Cancel appointment',
    'no_show' => 'Mark no-show',
    'record_donation' => 'Record donation',
    'donation_recorded' => 'Donation recorded',

    'confirmed' => 'The appointment has been confirmed.',
    'cancelled' => 'The appointment has been cancelled.',
    'marked_no_show' => 'The appointment has been marked as a no-show.',

    'errors' => [
        'past_date' => 'Choose a date and time in the future.',
        'already_booked' => 'You already have a pending or confirmed appointment. Cancel it first to book another one.',
        'not_eligible' => 'Not eligible to donate on that date:',
        'drive_not_active' => 'This blood drive is not open for bookings.',
        'drive_full' => 'This blood drive is full. Choose another drive or the main centre.',
        'outside_drive' => 'The blood drive runs from :start to :end. Choose a time in that window.',
        'cannot_cancel' => 'Only pending or confirmed appointments in the future can be cancelled.',
        'cannot_confirm' => 'Only pending appointments can be confirmed.',
        'cannot_no_show' => 'Only pending or confirmed appointments can be marked as a no-show.',
        'no_show_future' => 'An appointment can only be marked as a no-show after its time has passed.',
    ],

    'placeholder_title' => 'Record a donation',
    'placeholder_text' => 'The donation form (vitals, donation type and eligibility check) is built in the next phase.',
    'placeholder_for' => 'For appointment of :name (:code) on :date.',
];
