<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Which compatibility rules apply (blood_type_compatibility.component_group).
 */
enum ComponentGroup: string
{
    use HasOptions;

    case RedCells = 'red_cells';
    case Plasma = 'plasma';

    public function label(): string
    {
        return __('enums.component_group.'.$this->value);
    }
}
