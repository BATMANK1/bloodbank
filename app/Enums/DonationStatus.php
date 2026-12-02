<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status of a donation (donations.status).
 */
enum DonationStatus: string implements HasBadge
{
    use HasOptions;

    case Collected = 'collected';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('enums.donation_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Collected => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Collected => 'hourglass-split',
            self::Approved => 'check-circle',
            self::Rejected => 'x-octagon',
        };
    }

    /**
     * Donations that count for the minimum interval between donations.
     *
     * @return list<self>
     */
    public static function countingForInterval(): array
    {
        return [self::Collected, self::Approved];
    }
}
