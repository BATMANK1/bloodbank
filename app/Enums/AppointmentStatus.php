<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Status of a donor appointment (appointments.status).
 */
enum AppointmentStatus: string implements HasBadge
{
    use HasOptions;

    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return __('enums.appointment_status.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'primary',
            self::Completed => 'success',
            self::Cancelled => 'secondary',
            self::NoShow => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'hourglass-split',
            self::Confirmed => 'calendar-check',
            self::Completed => 'check-circle',
            self::Cancelled => 'x-circle',
            self::NoShow => 'person-x',
        };
    }

    /**
     * Pending and confirmed appointments are still "open": a donor may have only one.
     *
     * @return list<self>
     */
    public static function open(): array
    {
        return [self::Pending, self::Confirmed];
    }

    /**
     * Appointments that take a place at a blood drive (everything except
     * cancelled and no-show).
     *
     * @return list<self>
     */
    public static function occupyingSlot(): array
    {
        return [self::Pending, self::Confirmed, self::Completed];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }
}
