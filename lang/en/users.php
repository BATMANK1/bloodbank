<?php

return [
    'title' => 'Users',
    'create_title' => 'Create staff account',
    'edit_title' => 'Edit user',
    'list_caption' => 'User accounts',
    'new' => 'New staff account',
    'search_placeholder' => 'Name, email or phone',
    'empty' => 'No users match your search.',
    'any_role' => 'Any role',
    'any_status' => 'Any status',

    'fields' => [
        'name' => 'Full name',
        'email' => 'Email address',
        'phone' => 'Phone number',
        'role' => 'Role',
        'status' => 'Status',
    ],

    'create_intro' => 'Staff accounts are for administrators and technicians. Donors register themselves.',
    'role_help' => 'The role decides which pages the user can open.',
    'staff_role_only' => 'Choose a staff role. Donor accounts are created by registration.',
    'cannot_remove_own_admin' => 'You cannot remove your own access to user management.',
    'you' => 'you',

    'account' => 'Account',
    'activate' => 'Activate',
    'deactivate' => 'Deactivate',
    'activate_confirm' => 'Activate the account of :name? They will be able to log in again.',
    'deactivate_confirm' => 'Deactivate the account of :name? They will be logged out and their API tokens revoked.',
    'cannot_deactivate_self' => 'You cannot deactivate your own account.',
    'reset_password' => 'Send password reset link',
    'reset_password_confirm' => 'Send a password reset link to :email?',

    'created' => 'The account of :name has been created.',
    'updated' => 'The account of :name has been updated.',
    'activated' => 'The account of :name is active again.',
    'deactivated' => 'The account of :name has been deactivated.',
    'reset_link_sent' => 'A password reset link has been sent to :email.',
];
