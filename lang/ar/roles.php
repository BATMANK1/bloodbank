<?php

return [
    'names' => [
        'admin' => 'Administrator',
        'technician' => 'Technician',
        'donor' => 'Donor',
    ],

    'title' => 'Roles & permissions',
    'create_title' => 'Create role',
    'edit_title' => 'Edit role: :name',
    'list_caption' => 'Roles with their number of users and permissions',
    'new' => 'New role',
    'users_count' => 'Users',
    'permissions_count' => 'Permissions',
    'built_in' => 'Built-in',

    'fields' => [
        'name' => 'Role name',
        'permissions' => 'Permissions',
    ],

    'name_help' => 'Lower-case letters, numbers, - and _. For example: lab_supervisor.',
    'name_format' => 'The role name may only contain lower-case letters, numbers, - and _, and must start with a letter.',
    'protected_name' => 'Built-in roles cannot be renamed.',
    'permissions_intro' => 'Tick what users with this role may do. Changes apply immediately.',
    'select_all' => 'Select all in :module',
    'cannot_lock_out' => 'You cannot remove "Roles & permissions" from your own role.',
    'still_in_use' => 'This role still has users. Give them another role first.',
    'delete_confirm' => 'Delete the role :name? This cannot be undone.',
    'cannot_delete_built_in' => 'Built-in roles cannot be deleted.',

    'created' => 'The role :name has been created.',
    'updated' => 'The role :name has been updated.',
    'deleted' => 'The role :name has been deleted.',
];
