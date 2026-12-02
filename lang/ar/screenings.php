<?php

return [
    'title' => 'Screening',
    'waiting_title' => 'Donations waiting for screening',
    'waiting_caption' => 'Collected donations without lab results, oldest first',
    'empty' => 'No donations are waiting for screening.',
    'form_title' => 'Screening results',
    'form_intro' => 'Tick every marker that tested reactive. Any reactive marker fails the screening: the donation is rejected and the donor is deferred.',
    'markers' => 'Reactive markers',
    'marker_names' => [
        'hiv' => 'HIV',
        'hbv' => 'Hepatitis B (HBV)',
        'hcv' => 'Hepatitis C (HCV)',
        'syphilis' => 'Syphilis',
        'malaria' => 'Malaria',
    ],
    'reactive' => 'Reactive',
    'non_reactive' => 'Non-reactive',
    'processing' => 'Processing',
    'keep_whole' => 'Keep as one whole-blood unit',
    'separate' => 'Separate into red cells, plasma and platelets',
    'save' => 'Save results',
    'deferral_reason' => 'Screening',

    'fields' => [
        'blood_type' => 'Confirmed blood type',
        'result' => 'Result',
        'tested_at' => 'Tested',
        'tested_by' => 'Tested by',
        'notes' => 'Lab notes',
    ],

    'saved_passed' => 'Screening passed. The donation is approved and the units were added to the inventory.',
    'saved_failed' => 'Screening failed. The donation is rejected and the donor has been deferred.',

    'errors' => [
        'already_screened' => 'This donation has already been screened.',
    ],
];
