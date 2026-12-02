<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * How urgent a hospital request is (blood_requests.urgency).
 */
enum RequestUrgency: string implements HasBadge
{
    use HasOptions;

    case Normal = 'normal';
    case Urgent = 'urgent';
    case Emergency = 'emergency';

    public function label(): string
    {
        return __('enums.request_urgency.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Normal => 'secondary',
            self::Urgent => 'warning',
            self::Emergency => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Normal => 'clock',
            self::Urgent => 'exclamation-circle',
            self::Emergency => 'exclamation-triangle-fill',
        };
    }
}
