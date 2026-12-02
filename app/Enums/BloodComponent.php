<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Component of a blood unit or request (blood_units.component, blood_requests.component).
 */
enum BloodComponent: string
{
    use HasOptions;

    case WholeBlood = 'whole_blood';
    case RedCells = 'red_cells';
    case Plasma = 'plasma';
    case Platelets = 'platelets';

    public function label(): string
    {
        return __('enums.blood_component.'.$this->value);
    }

    /**
     * Days a unit of this component can be stored (config/bloodbank.php).
     */
    public function shelfLifeDays(): int
    {
        return (int) config('bloodbank.shelf_life_days.'.$this->value);
    }

    /**
     * Which compatibility table applies: red cells rules for whole blood and
     * red cells, plasma rules for plasma and platelets (SPEC §4).
     */
    public function componentGroup(): ComponentGroup
    {
        return match ($this) {
            self::WholeBlood, self::RedCells => ComponentGroup::RedCells,
            self::Plasma, self::Platelets => ComponentGroup::Plasma,
        };
    }
}
