<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * Staff see and handle all appointments; a donor only their own.
 */
class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('appointments.view-all');
    }

    /**
     * Confirm, cancel or mark no-show.
     */
    public function manage(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.manage');
    }

    public function book(User $user): bool
    {
        return $user->can('appointments.book-own');
    }

    /**
     * A donor may only cancel an appointment that belongs to them, even if
     * they guess another appointment's id.
     */
    public function cancelOwn(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.book-own')
            && $appointment->donor()->where('user_id', $user->id)->exists();
    }
}
