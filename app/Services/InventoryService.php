<?php

namespace App\Services;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Enums\ScreeningResult;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Screening;
use App\Models\User;
use App\Notifications\DonationApproved;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Screening results, blood units and stock (SPEC §5 "Donation → screening →
 * units" and "Inventory").
 */
class InventoryService
{
    /**
     * Store the lab screening of a collected donation and act on the result,
     * all in one transaction:
     * - passed: donation approved, donor blood type set, units created;
     * - failed (any reactive marker): donation rejected, no units, donor deferred.
     *
     * @param  array{blood_type_id: int|string, hiv?: bool, hbv?: bool, hcv?: bool, syphilis?: bool, malaria?: bool, separate?: bool, notes?: string|null}  $data
     *
     * @throws ValidationException when the donation was already screened.
     */
    public function recordScreening(Donation $donation, array $data, User $tester): Screening
    {
        return DB::transaction(function () use ($donation, $data, $tester): Screening {
            $donation = Donation::whereKey($donation->id)->lockForUpdate()->firstOrFail();

            if ($donation->status !== DonationStatus::Collected || $donation->screening()->exists()) {
                throw ValidationException::withMessages(['donation' => __('screenings.errors.already_screened')]);
            }

            $markers = [];
            foreach (Screening::MARKERS as $marker) {
                $markers[$marker] = (bool) ($data[$marker] ?? false);
            }
            $failed = in_array(true, $markers, true);

            $screening = $donation->screening()->create([
                ...$markers,
                'tested_by' => $tester->id,
                'tested_at' => now(),
                'blood_type_id' => $data['blood_type_id'],
                'result' => $failed ? ScreeningResult::Failed : ScreeningResult::Passed,
                'notes' => $data['notes'] ?? null,
            ]);

            $donor = $donation->donor()->firstOrFail();

            if ($failed) {
                $donation->update(['status' => DonationStatus::Rejected]);
                $donor->update([
                    'deferred_until' => now()->addDays((int) config('bloodbank.deferral_days.screening_failed'))->toDateString(),
                    'deferral_reason' => __('screenings.deferral_reason'),
                ]);

                return $screening;
            }

            $donation->update(['status' => DonationStatus::Approved]);
            $donor->update(['blood_type_id' => $data['blood_type_id']]);

            $bloodType = BloodType::findOrFail($data['blood_type_id']);
            foreach ($this->componentsFor($donation->donation_type, (bool) ($data['separate'] ?? false)) as $component) {
                $this->createUnit($donation, $bloodType, $component);
            }

            $donor->user()->first()?->notify(new DonationApproved($donation));

            return $screening;
        });
    }

    /**
     * The components a donation becomes. Only whole blood can be separated.
     *
     * @return list<BloodComponent>
     */
    public function componentsFor(DonationType $type, bool $separate): array
    {
        return match ($type) {
            DonationType::Plasma => [BloodComponent::Plasma],
            DonationType::Platelets => [BloodComponent::Platelets],
            DonationType::WholeBlood => $separate
                ? [BloodComponent::RedCells, BloodComponent::Plasma, BloodComponent::Platelets]
                : [BloodComponent::WholeBlood],
        };
    }

    /**
     * Discard an available or reserved unit, with a reason.
     *
     * @throws ValidationException when the unit is already final.
     */
    public function discard(BloodUnit $unit, string $reason): void
    {
        if ($unit->status->isFinal()) {
            throw ValidationException::withMessages(['discard_reason' => __('inventory.errors.final')]);
        }

        $unit->update([
            'status' => BloodUnitStatus::Discarded,
            'discarded_at' => now(),
            'discard_reason' => $reason,
        ]);
    }

    public function updateStorageLocation(BloodUnit $unit, ?string $location): void
    {
        $unit->update(['storage_location' => $location]);
    }

    /**
     * Mark available and reserved units whose expiry has passed as expired.
     *
     * @return int How many units were marked.
     */
    public function expireUnits(): int
    {
        return BloodUnit::query()
            ->whereIn('status', [BloodUnitStatus::Available, BloodUnitStatus::Reserved])
            ->where('expires_at', '<=', now())
            ->update(['status' => BloodUnitStatus::Expired, 'updated_at' => now()]);
    }

    /**
     * Available units per blood type and component, with a low-stock flag.
     *
     * @return Collection<int, array{blood_type: BloodType, counts: array<string, array{count: int, low: bool}>}>
     */
    public function stockSummary(): Collection
    {
        $threshold = (int) config('bloodbank.low_stock_threshold');

        $counts = BloodUnit::query()
            ->available()
            ->select('blood_type_id', 'component', DB::raw('count(*) as total'))
            ->groupBy('blood_type_id', 'component')
            ->get()
            ->mapWithKeys(fn (BloodUnit $row) => [$row->blood_type_id.'-'.$row->component->value => (int) $row->getAttribute('total')]);

        return BloodType::orderBy('id')->get()->map(function (BloodType $type) use ($counts, $threshold): array {
            $row = [];
            foreach (BloodComponent::cases() as $component) {
                $count = $counts[$type->id.'-'.$component->value] ?? 0;
                $row[$component->value] = ['count' => $count, 'low' => $count < $threshold];
            }

            return ['blood_type' => $type, 'counts' => $row];
        });
    }

    /**
     * Blood type + component pairs below the low-stock threshold.
     *
     * @return list<array{blood_type: string, component: BloodComponent, count: int}>
     */
    public function lowStock(): array
    {
        $low = [];
        foreach ($this->stockSummary() as $row) {
            foreach ($row['counts'] as $component => $cell) {
                if ($cell['low']) {
                    $low[] = ['blood_type' => $row['blood_type']->code, 'component' => BloodComponent::from($component), 'count' => $cell['count']];
                }
            }
        }

        return $low;
    }

    /**
     * Available units per blood type and component, and how many of them
     * expire within the given number of days (SOAP GetBloodStock). Every
     * pair is listed, also with zero units; the filters narrow the list.
     *
     * @return list<array{blood_type: string, component: BloodComponent, available: int, expiring: int}>
     */
    public function stockWithExpiry(?string $bloodTypeCode = null, ?BloodComponent $component = null, int $expiringWithinDays = 7): array
    {
        $counts = BloodUnit::query()
            ->available()
            ->selectRaw(
                'blood_type_id, component, count(*) as total, sum(case when expires_at <= ? then 1 else 0 end) as expiring',
                [now()->addDays($expiringWithinDays)],
            )
            ->groupBy('blood_type_id', 'component')
            ->get()
            ->keyBy(fn (BloodUnit $row): string => $row->blood_type_id.'-'.$row->component->value);

        $rows = [];
        $types = BloodType::query()
            ->when($bloodTypeCode, fn ($query, string $code) => $query->where('code', $code))
            ->orderBy('id')
            ->get();

        foreach ($types as $type) {
            foreach (BloodComponent::cases() as $case) {
                if ($component !== null && $case !== $component) {
                    continue;
                }
                $row = $counts->get($type->id.'-'.$case->value);
                $rows[] = [
                    'blood_type' => $type->code,
                    'component' => $case,
                    'available' => (int) $row?->getAttribute('total'),
                    'expiring' => (int) $row?->getAttribute('expiring'),
                ];
            }
        }

        return $rows;
    }

    private function createUnit(Donation $donation, BloodType $bloodType, BloodComponent $component): BloodUnit
    {
        $volume = $donation->donation_type === DonationType::WholeBlood
            ? (int) config('bloodbank.component_volume_ml.'.$component->value)
            : $donation->volume_ml;

        return BloodUnit::create([
            'unit_number' => BloodUnit::nextUnitNumber(),
            'donation_id' => $donation->id,
            'blood_type_id' => $bloodType->id,
            'component' => $component,
            'volume_ml' => $volume,
            'collected_at' => $donation->donated_at,
            'expires_at' => $donation->donated_at->copy()->addDays($component->shelfLifeDays()),
            'status' => BloodUnitStatus::Available,
        ]);
    }
}
