<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\BloodDriveStatus;
use App\Models\BloodDrive;
use App\Models\User;
use App\Notifications\AppointmentCancelled;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Rules for blood drives that go beyond simple create/update.
 */
class BloodDriveService
{
    /**
     * Cancel a drive. Its open appointments are cancelled too, so donors don't
     * turn up at a drive that will not happen.
     *
     * @return int Number of appointments that were cancelled.
     */
    public function cancel(BloodDrive $drive, User $by): int
    {
        $cancelled = DB::transaction(function () use ($drive, $by): Collection {
            $drive->update(['status' => BloodDriveStatus::Cancelled]);

            $appointments = $drive->appointments()->open()->with('donor.user')->get();

            $drive->appointments()->whereKey($appointments->modelKeys())->update([
                'status' => AppointmentStatus::Cancelled,
                'notes' => __('drives.cancelled_note'),
                'handled_by' => $by->id,
            ]);

            return $appointments;
        });

        foreach ($cancelled as $appointment) {
            $appointment->donor?->user?->notify(new AppointmentCancelled($appointment));
        }

        return $cancelled->count();
    }
}
