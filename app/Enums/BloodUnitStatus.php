<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status of a blood unit (blood_units.status).
 */
enum BloodUnitStatus: string implements HasBadge
{
    use HasOptions;

    case Available = 'available';
    case Reserved = 'reserved';
    case Issued = 'issued';
    case Expired = 'expired';
    case Discarded = 'discarded';

    public function label(): string
    {
        return __('enums.blood_unit_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Reserved => 'info',
            self::Issued => 'primary',
            self::Expired => 'secondary',
            self::Discarded => 'dark',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Available => 'check-circle',
            self::Reserved => 'bookmark',
            self::Issued => 'truck',
            self::Expired => 'calendar-x',
            self::Discarded => 'trash',
        };
    }

    /**
     * Issued, expired and discarded units can't change any more.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Issued, self::Expired, self::Discarded], true);
    }
}
