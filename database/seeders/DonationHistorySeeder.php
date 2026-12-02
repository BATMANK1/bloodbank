<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Enums\ScreeningResult;
use App\Models\Appointment;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Screening;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

/**
 * Twelve months of donations with their appointments, screenings and units,
 * following the business rules: minimum intervals between donations, units
 * only from passed screenings, failed screenings defer the donor.
 *
 * Units are all created "available" here. BloodRequestSeeder issues some of
 * them and InventoryStatusSeeder then expires the old ones.
 */
class DonationHistorySeeder extends Seeder
{
    /** How common each blood type is among the generated donors (weights). */
    private const TYPE_WEIGHTS = ['O+' => 36, 'A+' => 28, 'B+' => 16, 'O-' => 6, 'A-' => 5, 'AB+' => 5, 'B-' => 3, 'AB-' => 1];

    /** @var list<int> */
    private array $technicianIds = [];

    /** @var Collection<string, BloodType> */
    private Collection $bloodTypes;

    /** @var array<int, string> donor id => blood type code the lab will find */
    private array $trueBloodTypes = [];

    /** @var array<int, array{date: CarbonImmutable, type: DonationType}> donor id => last counted donation */
    private array $lastDonations = [];

    /** @var array<int, true> donors deferred after a failed screening */
    private array $deferredDonors = [];

    private int $donationCount = 0;

    public function run(): void
    {
        $this->technicianIds = User::role('technician')->pluck('id')->all();
        $this->bloodTypes = BloodType::all()->keyBy('code');

        $this->seedTestDonorHistory();
        $this->seedGeneratedDonations();
    }

    /**
     * donor@: three approved whole-blood donations, the last 120 days ago (eligible now).
     * donor2@: one approved whole-blood donation 20 days ago (not eligible).
     */
    private function seedTestDonorHistory(): void
    {
        $donor = Donor::whereRelation('user', 'email', 'donor@bloodbank.test')->firstOrFail();
        $this->trueBloodTypes[$donor->id] = 'O+';

        foreach ([300, 210, 120] as $daysAgo) {
            $this->recordDonation($donor, $this->daysAgo($daysAgo), DonationType::WholeBlood, 'passed', separate: true);
        }

        $donor2 = Donor::whereRelation('user', 'email', 'donor2@bloodbank.test')->firstOrFail();
        $this->trueBloodTypes[$donor2->id] = 'A+';
        $this->recordDonation($donor2, $this->daysAgo(20), DonationType::WholeBlood, 'passed', separate: true);
    }

    /**
     * 46 more donations: a few waiting for screening, some recent ones that make
     * units expire within 7 days, and older ones spread over the year.
     */
    private function seedGeneratedDonations(): void
    {
        $donors = Donor::whereDoesntHave('user', fn ($q) => $q->whereIn('email', ['donor@bloodbank.test', 'donor2@bloodbank.test']))
            ->get();

        $weightedCodes = [];
        foreach (self::TYPE_WEIGHTS as $code => $weight) {
            array_push($weightedCodes, ...array_fill(0, $weight, $code));
        }
        foreach ($donors as $donor) {
            $this->trueBloodTypes[$donor->id] = fake()->randomElement($weightedCodes);
        }

        // [days ago, donation type or null for random, outcome, force separation]
        $plan = [
            [1, DonationType::WholeBlood, 'collected', false],
            [1, DonationType::WholeBlood, 'collected', false],
            [2, DonationType::Plasma, 'collected', false],
            [3, DonationType::Platelets, 'passed', false],
            [4, DonationType::Platelets, 'passed', false],
            [36, DonationType::WholeBlood, 'passed', true],
            [37, DonationType::WholeBlood, 'passed', true],
            [38, DonationType::WholeBlood, 'passed', true],
            [39, DonationType::WholeBlood, 'passed', true],
            [40, DonationType::WholeBlood, 'passed', true],
        ];

        foreach ([5, 7, 9, 12, 15, 18, 21, 24, 27, 30, 33] as $daysAgo) {
            $plan[] = [$daysAgo, null, $daysAgo === 15 ? 'failed' : 'passed', false];
        }

        // 25 older donations, about two per month, so the monthly chart has no gaps.
        for ($index = 0; $index < 25; $index++) {
            $daysAgo = 45 + $index * 12 + fake()->numberBetween(0, 10);
            $plan[] = [$daysAgo, null, in_array($index, [3, 11, 19], true) ? 'failed' : 'passed', false];
        }

        // Oldest first, so the interval rule can be checked as we go.
        usort($plan, fn (array $a, array $b) => $b[0] <=> $a[0]);

        foreach ($plan as [$daysAgo, $type, $outcome, $forceSeparation]) {
            $date = $this->daysAgo($daysAgo);
            $type ??= fake()->randomElement([DonationType::WholeBlood, DonationType::WholeBlood, DonationType::WholeBlood, DonationType::WholeBlood, DonationType::Plasma]);
            $donor = $this->pickDonorWhoCanDonate($donors, $date);

            if ($donor === null) {
                continue;
            }

            $separate = $forceSeparation || fake()->boolean(75);
            $this->recordDonation($donor, $date, $type, $outcome, $separate);
        }
    }

    /**
     * A random donor who is not deferred and whose last donation is far enough back.
     *
     * @param  Collection<int, Donor>  $donors
     */
    private function pickDonorWhoCanDonate(Collection $donors, CarbonImmutable $date): ?Donor
    {
        $candidates = $donors->filter(function (Donor $donor) use ($date): bool {
            if (isset($this->deferredDonors[$donor->id])) {
                return false;
            }

            $last = $this->lastDonations[$donor->id] ?? null;

            return $last === null
                || $last['date']->startOfDay()->addDays($last['type']->intervalDays())->lte($date->startOfDay());
        });

        return $candidates->isEmpty() ? null : $candidates->random();
    }

    /**
     * Create the appointment (most donations), the donation, the screening and the units.
     *
     * @param  'collected'|'passed'|'failed'  $outcome
     */
    private function recordDonation(Donor $donor, CarbonImmutable $donatedAt, DonationType $type, string $outcome, bool $separate): void
    {
        $technicianId = fake()->randomElement($this->technicianIds);
        $isWalkIn = (++$this->donationCount % 6) === 0;

        $appointment = $isWalkIn ? null : Appointment::create([
            'donor_id' => $donor->id,
            'scheduled_at' => $donatedAt,
            'status' => AppointmentStatus::Completed,
            'handled_by' => $technicianId,
        ]);

        $minimumHemoglobin = (float) config('bloodbank.min_hemoglobin.'.$donor->gender->value);

        $donation = Donation::create([
            'donor_id' => $donor->id,
            'appointment_id' => $appointment?->id,
            'technician_id' => $technicianId,
            'donated_at' => $donatedAt,
            'donation_type' => $type,
            'volume_ml' => $type->defaultVolume(),
            'hemoglobin' => round($minimumHemoglobin + fake()->randomFloat(1, 0.3, 3.0), 1),
            'systolic' => fake()->numberBetween(105, 135),
            'diastolic' => fake()->numberBetween(65, 85),
            'pulse' => fake()->numberBetween(60, 90),
            'temperature' => fake()->randomFloat(1, 36.4, 37.2),
            'weight_kg' => $donor->weight_kg,
            'status' => DonationStatus::Collected,
            'notes' => $isWalkIn ? 'Walk-in donor' : null,
        ]);

        $this->lastDonations[$donor->id] = ['date' => $donatedAt, 'type' => $type];

        if ($outcome === 'collected') {
            return;
        }

        $bloodType = $this->bloodTypes[$this->trueBloodTypes[$donor->id]];
        $testedAt = $donatedAt->addDay()->setTime(11, 0);
        $testedAt = $testedAt->isFuture() ? now()->toImmutable() : $testedAt;
        $failed = $outcome === 'failed';

        Screening::create([
            'donation_id' => $donation->id,
            'tested_by' => fake()->randomElement($this->technicianIds),
            'tested_at' => $testedAt,
            'blood_type_id' => $bloodType->id,
            'hiv' => false,
            'hbv' => $failed,
            'hcv' => false,
            'syphilis' => false,
            'malaria' => false,
            'result' => $failed ? ScreeningResult::Failed : ScreeningResult::Passed,
            'notes' => $failed ? 'Reactive HBV marker, confirmed by repeat test.' : null,
        ]);

        if ($failed) {
            $donation->update(['status' => DonationStatus::Rejected]);
            $donor->update([
                'deferred_until' => $testedAt->addDays((int) config('bloodbank.deferral_days.screening_failed'))->toDateString(),
                'deferral_reason' => 'Screening',
            ]);
            $this->deferredDonors[$donor->id] = true;

            return;
        }

        $donation->update(['status' => DonationStatus::Approved]);
        $donor->update(['blood_type_id' => $bloodType->id]);

        foreach ($this->componentsFor($type, $separate) as $component) {
            $volume = in_array($type, [DonationType::Plasma, DonationType::Platelets], true)
                ? $donation->volume_ml
                : (int) config('bloodbank.component_volume_ml.'.$component->value);

            BloodUnit::create([
                'unit_number' => BloodUnit::nextUnitNumber((int) $donatedAt->format('Y')),
                'donation_id' => $donation->id,
                'blood_type_id' => $bloodType->id,
                'component' => $component,
                'volume_ml' => $volume,
                'collected_at' => $donatedAt,
                'expires_at' => $donatedAt->addDays($component->shelfLifeDays()),
                'status' => BloodUnitStatus::Available,
                'storage_location' => $this->storageFor($component),
            ]);
        }
    }

    /**
     * @return list<BloodComponent>
     */
    private function componentsFor(DonationType $type, bool $separate): array
    {
        return match ($type) {
            DonationType::Plasma => [BloodComponent::Plasma],
            DonationType::Platelets => [BloodComponent::Platelets],
            DonationType::WholeBlood => $separate
                ? [BloodComponent::RedCells, BloodComponent::Plasma, BloodComponent::Platelets]
                : [BloodComponent::WholeBlood],
        };
    }

    private function storageFor(BloodComponent $component): string
    {
        $prefix = match ($component) {
            BloodComponent::WholeBlood => 'Fridge W',
            BloodComponent::RedCells => 'Fridge R',
            BloodComponent::Plasma => 'Freezer P',
            BloodComponent::Platelets => 'Agitator T',
        };

        return $prefix.'-'.fake()->numberBetween(1, 6);
    }

    private function daysAgo(int $days): CarbonImmutable
    {
        return now()->toImmutable()->subDays($days)->setTime(fake()->numberBetween(8, 14), fake()->randomElement([0, 15, 30, 45]));
    }
}
