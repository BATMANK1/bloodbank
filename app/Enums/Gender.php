<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Donor gender (donors.gender). Used for the hemoglobin rule.
 */
enum Gender: string
{
    use HasOptions;

    case Male = 'male';
    case Female = 'female';

    public function label(): string
    {
        return __('enums.gender.'.$this->value);
    }
}
