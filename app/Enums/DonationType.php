<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Kind of donation (donations.donation_type).
 */
enum DonationType: string
{
    use HasOptions;

    case WholeBlood = 'whole_blood';
    case Plasma = 'plasma';
    case Platelets = 'platelets';

    public function label(): string
    {
        return __('enums.donation_type.'.$this->value);
    }

    /**
     * Minimum days the donor must wait after a donation of this type (config/bloodbank.php).
     */
    public function intervalDays(): int
    {
        return (int) config('bloodbank.donation_interval_days.'.$this->value);
    }

    /**
     * Usual collected volume for this type, in millilitres.
     */
    public function defaultVolume(): int
    {
        return (int) config('bloodbank.default_volume_ml.'.$this->value);
    }
}
