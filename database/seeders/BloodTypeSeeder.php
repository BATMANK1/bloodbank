<?php

namespace Database\Seeders;

use App\Enums\ComponentGroup;
use App\Models\BloodType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The 8 blood types and the compatibility table from SPEC §4.
 */
class BloodTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (BloodType::CODES as $code) {
            BloodType::firstOrCreate(['code' => $code], [
                'abo_group' => rtrim($code, '+-'),
                'rh_factor' => substr($code, -1),
            ]);
        }

        $types = BloodType::all()->keyBy('code');
        $rows = [];

        foreach ($types as $donor) {
            foreach ($types as $recipient) {
                if (self::redCellsCompatible($donor, $recipient)) {
                    $rows[] = self::row($donor, $recipient, ComponentGroup::RedCells);
                }

                if (self::plasmaCompatible($donor, $recipient)) {
                    $rows[] = self::row($donor, $recipient, ComponentGroup::Plasma);
                }
            }
        }

        DB::table('blood_type_compatibility')->insertOrIgnore($rows);
    }

    /**
     * Red cells (and whole blood): the recipient must have every antigen the donor
     * has. ABO: O gives to all, A to A/AB, B to B/AB, AB to AB. Rh: a negative
     * donor gives to both, a positive donor only to positive recipients.
     */
    public static function redCellsCompatible(BloodType $donor, BloodType $recipient): bool
    {
        $aboOk = $donor->abo_group === 'O'
            || $donor->abo_group === $recipient->abo_group
            || $recipient->abo_group === 'AB';

        $rhOk = $donor->rh_factor === '-' || $recipient->rh_factor === '+';

        return $aboOk && $rhOk;
    }

    /**
     * Plasma (and platelets in this project): the reverse ABO rule, Rh ignored.
     * AB gives to all, A to A/O, B to B/O, O to O.
     */
    public static function plasmaCompatible(BloodType $donor, BloodType $recipient): bool
    {
        return $donor->abo_group === 'AB'
            || $donor->abo_group === $recipient->abo_group
            || $recipient->abo_group === 'O';
    }

    /**
     * @return array{donor_blood_type_id: int, recipient_blood_type_id: int, component_group: string}
     */
    private static function row(BloodType $donor, BloodType $recipient, ComponentGroup $group): array
    {
        return [
            'donor_blood_type_id' => $donor->id,
            'recipient_blood_type_id' => $recipient->id,
            'component_group' => $group->value,
        ];
    }
}
