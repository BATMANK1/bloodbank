<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\BloodDriveStatus;
use App\Models\BloodDrive;
use App\Models\User;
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
        return DB::transaction(function () use ($drive, $by): int {
            $drive->update(['status' => BloodDriveStatus::Cancelled]);

            return $drive->appointments()
                ->open()
                ->update([
                    'status' => AppointmentStatus::Cancelled,
                    'notes' => __('drives.cancelled_note'),
                    'handled_by' => $by->id,
                ]);
        });
    }
}
