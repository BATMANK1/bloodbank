<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Outcome of the lab screening (screenings.result), set by the service.
 */
enum ScreeningResult: string implements HasBadge
{
    use HasOptions;

    case Passed = 'passed';
    case Failed = 'failed';

    public function label(): string
    {
        return __('enums.screening_result.'.$this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Passed => 'success',
            self::Failed => 'danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Passed => 'shield-check',
            self::Failed => 'shield-exclamation',
        };
    }
}
