<?php

return [
    'title' => 'Hospitals',
    'create_title' => 'Add hospital',
    'edit_title' => 'Edit hospital',
    'list_caption' => 'Hospitals that request blood',
    'new' => 'Add hospital',
    'search_placeholder' => 'Name, code or phone',
    'empty' => 'No hospitals match your search.',
    'any_city' => 'Any city',
    'any_status' => 'Any status',
    'requests_count' => 'Requests',
    'recent_requests' => 'Latest requests',
    'recent_requests_caption' => 'The 10 latest blood requests from this hospital',
    'no_requests' => 'This hospital has not sent any requests yet.',
    'code_help' => 'The code is created automatically.',

    'fields' => [
        'code' => 'Code',
        'name' => 'Hospital name',
        'city' => 'City',
        'phone' => 'Phone',
        'email' => 'Email',
        'address' => 'Address',
        'is_active' => 'Active (can send requests)',
        'status' => 'Status',
    ],

    'request_fields' => [
        'code' => 'Request',
        'blood_type' => 'Blood type',
        'component' => 'Component',
        'units' => 'Units',
        'status' => 'Status',
        'date' => 'Date',
    ],

    'delete_confirm' => 'Delete :name? Its past requests are kept.',
    'created' => 'The hospital :name has been added.',
    'updated' => 'The hospital :name has been updated.',
    'deleted' => 'The hospital :name has been deleted.',
];
