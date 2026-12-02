<?php

namespace App\Policies;

use App\Models\Donation;
use App\Models\User;

/**
 * Staff see all donations and record them; a donor sees only their own
 * history (never screening details), through the portal.
 */
class DonationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donations.view-all');
    }

    public function view(User $user, Donation $donation): bool
    {
        return $user->can('donations.view-all');
    }

    public function create(User $user): bool
    {
        return $user->can('donations.record');
    }

    /**
     * Enter the lab screening of a collected donation.
     */
    public function screen(User $user, Donation $donation): bool
    {
        return $user->can('screenings.record');
    }

    public function viewOwn(User $user): bool
    {
        return $user->can('donations.view-own') && $user->donor()->exists();
    }
}
