<?php

namespace App\Policies;

use App\Models\Donor;
use App\Models\User;

/**
 * Staff manage donors with the donors.* permissions. A donor only reaches
 * their own record through the donor portal, which never takes an id.
 */
class DonorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donors.view');
    }

    public function view(User $user, Donor $donor): bool
    {
        return $user->can('donors.view');
    }

    public function create(User $user): bool
    {
        return $user->can('donors.create');
    }

    public function update(User $user, Donor $donor): bool
    {
        return $user->can('donors.update');
    }

    /**
     * Setting or clearing a deferral is part of editing the donor (SPEC §3).
     */
    public function defer(User $user, Donor $donor): bool
    {
        return $user->can('donors.update');
    }

    public function delete(User $user, Donor $donor): bool
    {
        return $user->can('donors.delete');
    }

    /**
     * The donor portal (my profile, my eligibility) needs a donor profile.
     */
    public function usePortal(User $user): bool
    {
        return $user->can('profile.manage-own') && $user->donor()->exists();
    }
}
