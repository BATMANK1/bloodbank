<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status of a hospital blood request (blood_requests.status).
 */
enum BloodRequestStatus: string implements HasBadge
{
    use HasOptions;

    case Pending = 'pending';
    case Approved = 'approved';
    case PartiallyFulfilled = 'partially_fulfilled';
    case Fulfilled = 'fulfilled';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.blood_request_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'info',
            self::PartiallyFulfilled => 'primary',
            self::Fulfilled => 'success',
            self::Rejected => 'danger',
            self::Cancelled => 'secondary',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'hourglass-split',
            self::Approved => 'check2',
            self::PartiallyFulfilled => 'pie-chart',
            self::Fulfilled => 'check-circle',
            self::Rejected => 'x-octagon',
            self::Cancelled => 'x-circle',
        };
    }

    /**
     * Requests that may still receive units.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Approved, self::PartiallyFulfilled];
    }
}
