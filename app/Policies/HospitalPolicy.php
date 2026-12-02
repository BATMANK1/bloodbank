<?php

namespace App\Policies;

use App\Models\Hospital;
use App\Models\User;

/**
 * Staff can see hospitals (hospitals.view); only admins change them (hospitals.manage).
 */
class HospitalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('hospitals.view');
    }

    public function view(User $user, Hospital $hospital): bool
    {
        return $user->can('hospitals.view');
    }

    public function create(User $user): bool
    {
        return $user->can('hospitals.manage');
    }

    public function update(User $user, Hospital $hospital): bool
    {
        return $user->can('hospitals.manage');
    }

    public function delete(User $user, Hospital $hospital): bool
    {
        return $user->can('hospitals.manage');
    }
}
