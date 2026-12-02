<?php

namespace App\Policies;

use App\Enums\BloodDriveStatus;
use App\Models\BloodDrive;
use App\Models\User;

/**
 * Everyone with drives.view sees drives; drives.manage plans and cancels them.
 */
class BloodDrivePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('drives.view');
    }

    public function view(User $user, BloodDrive $bloodDrive): bool
    {
        return $user->can('drives.view');
    }

    public function create(User $user): bool
    {
        return $user->can('drives.manage');
    }

    public function update(User $user, BloodDrive $bloodDrive): bool
    {
        return $user->can('drives.manage') && $bloodDrive->status !== BloodDriveStatus::Cancelled;
    }

    /**
     * Only planned or active drives can be cancelled.
     */
    public function cancel(User $user, BloodDrive $bloodDrive): bool
    {
        return $user->can('drives.manage')
            && in_array($bloodDrive->status, [BloodDriveStatus::Planned, BloodDriveStatus::Active], true);
    }
}
