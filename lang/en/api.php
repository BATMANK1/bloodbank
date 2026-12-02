<?php

return [
    'errors' => [
        'unauthenticated' => 'You are not logged in, or your token is invalid or revoked.',
        'forbidden' => 'You do not have permission to do this.',
        'not_found' => 'The requested record was not found.',
        'method_not_allowed' => 'This method is not allowed for this URL.',
        'too_many_requests' => 'Too many requests. Please wait a minute and try again.',
        'server_error' => 'Something went wrong on the server.',
        'donation_refused' => 'The donation cannot be taken.',
    ],
    'logged_out' => 'The token was revoked. You are logged out.',
    'appointment_cancelled' => 'The appointment was cancelled.',
    'statuses' => [
        'confirmed' => 'confirm',
        'cancelled' => 'cancel',
        'no_show' => 'mark as no-show',
    ],

    // API tokens section of the profile page
    'tokens' => [
        'title' => 'API tokens',
        'intro' => 'A token lets another program (the desktop app, the SOAP demo or Claude through MCP) use the blood bank as you. Keep it secret, like a password.',
        'name' => 'Token name',
        'name_help' => 'A name that tells you where the token is used, for example "Desktop app".',
        'create' => 'Create token',
        'created' => 'Token ":name" created. Copy it now: it will not be shown again.',
        'new_token_label' => 'Your new token',
        'copy_hint' => 'Select the text and copy it. Use it as "Authorization: Bearer <token>".',
        'caption' => 'Your API tokens',
        'last_used' => 'Last used',
        'created_at' => 'Created',
        'never_used' => 'Never',
        'none' => 'You have no API tokens.',
        'revoke' => 'Revoke',
        'revoke_named' => 'Revoke token :name',
        'revoke_confirm' => 'Revoke the token ":name"? Programs using it will stop working.',
        'revoked' => 'Token ":name" revoked.',
    ],
];
