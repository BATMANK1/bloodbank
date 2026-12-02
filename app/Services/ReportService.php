<?php

namespace App\Services;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Enums\RequestUrgency;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use Carbon\CarbonImmutable;

/**
 * The tables of the reports page (SPEC §10), for a date range. Every table
 * is ['columns' => [key => heading], 'rows' => [[key => value]], 'footer' => row|null],
 * so the page and the CSV export show exactly the same numbers.
 */
class ReportService
{
    /** Tables offered on the page and for CSV export. */
    public const TABLES = ['donations', 'units', 'requests', 'top_donors'];

    /**
     * @return array{columns: array<string, string>, rows: list<array<string, string|int|float>>, footer: array<string, string|int|float>|null}
     */
    public function table(string $name, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return match ($name) {
            'donations' => $this->donationsByBloodType($from, $to),
            'units' => $this->units($from, $to),
            'requests' => $this->requests($from, $to),
            'top_donors' => $this->topDonors($from, $to),
        };
    }

    /**
     * Donations in the range, by the donor's blood type and the donation type.
     *
     * @return array{columns: array<string, string>, rows: list<array<string, string|int|float>>, footer: array<string, string|int|float>|null}
     */
    public function donationsByBloodType(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $donations = Donation::query()
            ->join('donors', 'donors.id', '=', 'donations.donor_id')
            ->whereBetween('donations.donated_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('donors.blood_type_id, donations.donation_type, count(*) as total')
            ->groupBy('donors.blood_type_id', 'donations.donation_type')
            ->get();

        $types = DonationType::cases();
        $columns = ['blood_type' => __('reports.columns.blood_type')];
        foreach ($types as $type) {
            $columns[$type->value] = $type->label();
        }
        $columns['total'] = __('reports.columns.total');

        $bloodTypes = BloodType::orderBy('id')->pluck('code', 'id')->all() + ['' => __('donors.unknown')];
        $rows = [];
        $footer = ['blood_type' => __('reports.columns.total')] + array_fill_keys([...array_map(fn (DonationType $type) => $type->value, $types), 'total'], 0);

        foreach ($bloodTypes as $id => $code) {
            $row = ['blood_type' => $code];
            foreach ($types as $type) {
                $row[$type->value] = (int) $donations
                    ->first(fn ($item) => (string) $item->blood_type_id === (string) $id && $item->getRawOriginal('donation_type') === $type->value)
                    ?->getAttribute('total');
                $footer[$type->value] += $row[$type->value];
            }
            $row['total'] = array_sum(array_map(fn (DonationType $type) => $row[$type->value], $types));
            $footer['total'] += $row['total'];
            $rows[] = $row;
        }

        return ['columns' => $columns, 'rows' => $rows, 'footer' => $footer];
    }

    /**
     * Units collected, issued, expired and discarded in the range, by
     * component, with wastage = (expired + discarded) / collected.
     *
     * @return array{columns: array<string, string>, rows: list<array<string, string|int|float>>, footer: array<string, string|int|float>|null}
     */
    public function units(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $range = [$from->startOfDay(), $to->endOfDay()];
        $count = fn (string $column, ?BloodUnitStatus $status = null) => BloodUnit::query()
            ->whereBetween($column, $range)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->selectRaw('component, count(*) as total')
            ->groupBy('component')
            ->pluck('total', 'component');

        $collected = $count('collected_at');
        $issued = $count('issued_at');
        $expired = $count('expires_at', BloodUnitStatus::Expired);
        $discarded = $count('discarded_at');

        $rows = [];
        $sum = ['collected' => 0, 'issued' => 0, 'expired' => 0, 'discarded' => 0];
        foreach (BloodComponent::cases() as $component) {
            $row = [
                'component' => $component->label(),
                'collected' => (int) ($collected[$component->value] ?? 0),
                'issued' => (int) ($issued[$component->value] ?? 0),
                'expired' => (int) ($expired[$component->value] ?? 0),
                'discarded' => (int) ($discarded[$component->value] ?? 0),
            ];
            foreach ($sum as $key => $value) {
                $sum[$key] = $value + $row[$key];
            }
            $rows[] = [...$row, 'wastage' => $this->percent($row['expired'] + $row['discarded'], $row['collected'])];
        }

        return [
            'columns' => [
                'component' => __('reports.columns.component'),
                'collected' => __('reports.columns.collected'),
                'issued' => __('reports.columns.issued'),
                'expired' => __('reports.columns.expired'),
                'discarded' => __('reports.columns.discarded'),
                'wastage' => __('reports.columns.wastage'),
            ],
            'rows' => $rows,
            'footer' => ['component' => __('reports.columns.total'), ...$sum, 'wastage' => $this->percent($sum['expired'] + $sum['discarded'], $sum['collected'])],
        ];
    }

    /**
     * Requests created in the range, by urgency: fulfilment rate (fulfilled
     * out of the requests that were not rejected or cancelled) and the
     * average hours from request to complete fulfilment.
     *
     * @return array{columns: array<string, string>, rows: list<array<string, string|int|float>>, footer: array<string, string|int|float>|null}
     */
    public function requests(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $requests = BloodRequest::query()
            ->whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->get(['id', 'urgency', 'status', 'created_at', 'fulfilled_at']);

        $row = function (string $label, $group): array {
            $closed = $group->whereIn('status', [BloodRequestStatus::Rejected, BloodRequestStatus::Cancelled])->count();
            $fulfilled = $group->where('status', BloodRequestStatus::Fulfilled);
            $hours = $fulfilled->filter(fn (BloodRequest $request) => $request->fulfilled_at !== null)
                ->map(fn (BloodRequest $request) => $request->created_at->diffInMinutes($request->fulfilled_at) / 60);

            return [
                'urgency' => $label,
                'total' => $group->count(),
                'fulfilled' => $fulfilled->count(),
                'partially' => $group->where('status', BloodRequestStatus::PartiallyFulfilled)->count(),
                'rejected_cancelled' => $closed,
                'rate' => $this->percent($fulfilled->count(), $group->count() - $closed),
                'avg_hours' => $hours->isEmpty() ? '—' : round($hours->avg(), 1),
            ];
        };

        $rows = [];
        foreach (RequestUrgency::cases() as $urgency) {
            $rows[] = $row($urgency->label(), $requests->where('urgency', $urgency));
        }

        return [
            'columns' => [
                'urgency' => __('reports.columns.urgency'),
                'total' => __('reports.columns.requests'),
                'fulfilled' => __('reports.columns.fulfilled'),
                'partially' => __('reports.columns.partially'),
                'rejected_cancelled' => __('reports.columns.rejected_cancelled'),
                'rate' => __('reports.columns.rate'),
                'avg_hours' => __('reports.columns.avg_hours'),
            ],
            'rows' => $rows,
            'footer' => $row(__('reports.columns.total'), $requests),
        ];
    }

    /**
     * The ten donors with the most approved donations in the range.
     *
     * @return array{columns: array<string, string>, rows: list<array<string, string|int|float>>, footer: array<string, string|int|float>|null}
     */
    public function topDonors(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $donors = Donor::query()
            ->with(['user', 'bloodType'])
            ->withCount(['donations as approved_count' => fn ($query) => $query
                ->where('status', DonationStatus::Approved)
                ->whereBetween('donated_at', [$from->startOfDay(), $to->endOfDay()])])
            ->withSum(['donations as approved_volume' => fn ($query) => $query
                ->where('status', DonationStatus::Approved)
                ->whereBetween('donated_at', [$from->startOfDay(), $to->endOfDay()])], 'volume_ml')
            ->whereHas('donations', fn ($query) => $query
                ->where('status', DonationStatus::Approved)
                ->whereBetween('donated_at', [$from->startOfDay(), $to->endOfDay()]))
            ->orderByDesc('approved_count')
            ->orderByDesc('approved_volume')
            ->orderBy('donor_code')
            ->limit(10)
            ->get();

        return [
            'columns' => [
                'rank' => __('reports.columns.rank'),
                'donor_code' => __('reports.columns.donor_code'),
                'name' => __('reports.columns.name'),
                'blood_type' => __('reports.columns.blood_type'),
                'donations' => __('reports.columns.donations'),
                'volume' => __('reports.columns.volume'),
            ],
            'rows' => $donors->values()->map(fn (Donor $donor, int $index) => [
                'rank' => $index + 1,
                'donor_code' => $donor->donor_code,
                'name' => $donor->user->name,
                'blood_type' => $donor->bloodType?->code ?? __('donors.unknown'),
                'donations' => (int) $donor->getAttribute('approved_count'),
                'volume' => (int) $donor->getAttribute('approved_volume'),
            ])->all(),
            'footer' => null,
        ];
    }

    /**
     * A percentage with one decimal, or "—" when there is nothing to divide by.
     */
    private function percent(int $part, int $whole): float|string
    {
        return $whole > 0 ? round($part * 100 / $whole, 1) : '—';
    }
}
