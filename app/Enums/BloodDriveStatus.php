<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Life cycle of a blood drive (blood_drives.status).
 */
enum BloodDriveStatus: string implements HasBadge
{
    use HasOptions;

    case Planned = 'planned';
    case Active = 'active';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.blood_drive_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'info',
            self::Active => 'success',
            self::Completed => 'secondary',
            self::Cancelled => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Planned => 'calendar-event',
            self::Active => 'broadcast',
            self::Completed => 'check2-all',
            self::Cancelled => 'x-circle',
        };
    }
}
