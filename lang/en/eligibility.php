<?php

return [
    'eligible' => 'Eligible to donate',
    'not_eligible' => 'Not eligible to donate',
    'reasons_title' => 'Reasons',
    'next_date' => 'Eligible again from :date',
    'eligible_from_today' => 'You can donate today.',
    'no_next_date' => 'No date can be given. Please contact the blood bank.',

    'reasons' => [
        'too_young' => 'Donors must be at least :min years old (now :age).',
        'too_old' => 'Donors must be :max years old or younger (now :age).',
        'underweight' => 'Donors must weigh at least :min kg (recorded :weight kg).',
        'deferred' => 'Deferred until :date.',
        'too_soon' => 'Last :type donation was on :date; :days days must pass between donations.',
        'low_hemoglobin' => 'Hemoglobin :value g/dL is below the minimum of :minimum g/dL.',
    ],
];
