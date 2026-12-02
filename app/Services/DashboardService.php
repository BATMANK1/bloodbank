<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\DonationStatus;
use App\Enums\RequestUrgency;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * All numbers for the dashboards (SPEC §10). Every method returns plain
 * arrays, so the web views and GET /api/v1/dashboard use the same data.
 * The heavy aggregate queries are cached for 60 seconds.
 *
 * A chart is an array: type, labels, datasets (label + data), stacked and
 * a one-sentence summary used as the chart's aria-label.
 */
class DashboardService
{
    private const CACHE_SECONDS = 60;

    public function __construct(private InventoryService $inventory) {}

    /**
     * Choose the dashboard by permission, never by role name: users.manage →
     * admin, donations.record → technician, appointments.book-own with a
     * donor profile → donor, anything else → basic (no data).
     *
     * @return array{type: 'admin'|'technician'|'donor'|'basic', data: array<string, mixed>|null}
     */
    public function forUser(User $user, EligibilityService $eligibility): array
    {
        if ($user->can('users.manage')) {
            return ['type' => 'admin', 'data' => $this->admin()];
        }

        if ($user->can('donations.record')) {
            return ['type' => 'technician', 'data' => $this->technician()];
        }

        $donor = $user->can('appointments.book-own') ? $user->donor()->first() : null;
        if ($donor !== null) {
            return ['type' => 'donor', 'data' => $this->donor($donor, $eligibility)];
        }

        return ['type' => 'basic', 'data' => null];
    }

    /**
     * Admin: five cards, four charts, latest requests and low-stock alerts.
     *
     * @return array{cards: list<array{label: string, value: int, icon: string, url: string|null}>, charts: array<string, array<string, mixed>>, latest_requests: list<array<string, mixed>>, low_stock: list<array{blood_type: string, component: string, count: int}>}
     */
    public function admin(): array
    {
        return [
            'cards' => [
                $this->card('dashboard.cards.total_donors', Donor::count(), 'people', route('donors.index')),
                $this->card('dashboard.cards.donations_this_month', Donation::where('donated_at', '>=', now()->startOfMonth())->count(), 'droplet', route('donations.index')),
                $this->card('dashboard.cards.available_units', BloodUnit::available()->count(), 'box-seam', route('blood-units.index', ['status' => 'available'])),
                $this->card('dashboard.cards.pending_requests', BloodRequest::where('status', BloodRequestStatus::Pending)->count(), 'hourglass-split', route('blood-requests.index', ['status' => 'pending'])),
                $this->card('dashboard.cards.expiring_soon', BloodUnit::expiringWithin($this->expiringDays())->count(), 'clock-history', route('blood-units.index', ['expiring' => $this->expiringDays()])),
            ],
            'charts' => $this->cached('admin-charts', fn (): array => [
                'stock' => $this->stockChart(),
                'donations_per_month' => $this->donationsPerMonthChart(),
                'requests_by_status' => $this->requestsByStatusChart(),
                'donors_by_type' => $this->donorsByTypeChart(),
            ]),
            'latest_requests' => BloodRequest::with(['hospital', 'bloodType'])
                ->latest('id')
                ->limit(5)
                ->get()
                ->map(fn (BloodRequest $request) => $this->requestRow($request))
                ->all(),
            'low_stock' => $this->lowStock(),
        ];
    }

    /**
     * Technician: the day's work lists and the stock chart.
     *
     * @return array<string, mixed>
     */
    public function technician(): array
    {
        $todayAppointments = Appointment::query()
            ->with(['donor.user', 'bloodDrive'])
            ->whereDate('scheduled_at', today())
            ->whereIn('status', [AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::Completed])
            ->orderBy('scheduled_at')
            ->get();

        $toFulfil = BloodRequest::query()
            ->with(['hospital', 'bloodType'])
            ->withCount('bloodUnits')
            ->where(fn (Builder $query) => $query
                ->whereIn('status', [BloodRequestStatus::Approved, BloodRequestStatus::PartiallyFulfilled])
                ->orWhere(fn (Builder $emergency) => $emergency
                    ->where('status', BloodRequestStatus::Pending)
                    ->where('urgency', RequestUrgency::Emergency)))
            ->orderByRaw("CASE urgency WHEN 'emergency' THEN 0 WHEN 'urgent' THEN 1 ELSE 2 END")
            ->orderBy('needed_by')
            ->get();

        $expiring = BloodUnit::expiringWithin($this->expiringDays())->with('bloodType')->orderBy('expires_at')->get();
        $awaitingScreening = Donation::where('status', DonationStatus::Collected)->whereDoesntHave('screening')->count();

        return [
            'cards' => [
                $this->card('dashboard.cards.today_appointments', $todayAppointments->count(), 'calendar-day', route('appointments.index', ['period' => 'today'])),
                $this->card('dashboard.cards.awaiting_screening', $awaitingScreening, 'clipboard2-pulse', route('screenings.index')),
                $this->card('dashboard.cards.expiring_soon', $expiring->count(), 'clock-history', route('blood-units.index', ['expiring' => $this->expiringDays()])),
                $this->card('dashboard.cards.requests_to_fulfil', $toFulfil->count(), 'clipboard2-heart', route('blood-requests.index')),
            ],
            'today_appointments' => $todayAppointments->map(fn (Appointment $appointment) => [
                'id' => $appointment->id,
                'time' => $appointment->scheduled_at->format('H:i'),
                'donor_name' => $appointment->donor->user->name,
                'donor_code' => $appointment->donor->donor_code,
                'place' => $appointment->bloodDrive?->title ?? __('appointments.main_centre'),
                'status' => $appointment->status->value,
            ])->all(),
            'requests_to_fulfil' => $toFulfil->map(fn (BloodRequest $request) => [
                ...$this->requestRow($request),
                'issued' => $request->blood_units_count,
                'requested' => $request->units_requested,
            ])->all(),
            'expiring_units' => $expiring->take(10)->map(fn (BloodUnit $unit) => [
                'id' => $unit->id,
                'unit_number' => $unit->unit_number,
                'blood_type' => $unit->bloodType->code,
                'component' => $unit->component->label(),
                'expires_at' => $unit->expires_at->format('Y-m-d H:i'),
            ])->values()->all(),
            'charts' => $this->cached('technician-charts', fn (): array => ['stock' => $this->stockChart()]),
            'low_stock' => $this->lowStock(),
        ];
    }

    /**
     * Donor: only this donor's own data, plus public blood drives.
     *
     * @return array<string, mixed>
     */
    public function donor(Donor $donor, EligibilityService $eligibility): array
    {
        $result = $eligibility->check($donor);

        $next = $donor->appointments()
            ->with('bloodDrive')
            ->open()
            ->where('scheduled_at', '>=', now())
            ->orderBy('scheduled_at')
            ->first();

        // Drives that are running now or still to come; a drive whose end time has passed is left out.
        $drives = BloodDrive::query()
            ->withBookedCount()
            ->upcoming()
            ->orderBy('starts_at')
            ->limit(3)
            ->get();

        return [
            'eligibility' => $result->toArray(),
            'total_donations' => $donor->donations()->whereIn('status', DonationStatus::countingForInterval())->count(),
            'next_appointment' => $next ? [
                'scheduled_at' => $next->scheduled_at->format('Y-m-d H:i'),
                'place' => $next->bloodDrive?->title ?? __('appointments.main_centre'),
                'status' => $next->status->value,
            ] : null,
            'upcoming_drives' => $drives->map(fn (BloodDrive $drive) => [
                'id' => $drive->id,
                'title' => $drive->title,
                'city' => $drive->city,
                'starts_at' => $drive->starts_at->format('Y-m-d H:i'),
                'ends_at' => $drive->ends_at->format('Y-m-d H:i'),
                'in_progress' => $drive->isInProgress(),
                'places_left' => $drive->placesLeft(),
            ])->all(),
            'charts' => ['donations_per_year' => $this->donationsPerYearChart($donor)],
        ];
    }

    /**
     * Available units by blood type, one dataset per component (stacked bar).
     *
     * @return array<string, mixed>
     */
    public function stockChart(): array
    {
        $summary = $this->inventory->stockSummary();
        $datasets = [];
        $total = 0;

        foreach (BloodComponent::cases() as $component) {
            $data = $summary->map(fn (array $row) => $row['counts'][$component->value]['count'])->values()->all();
            $total += array_sum($data);
            $datasets[] = ['label' => $component->label(), 'data' => $data];
        }

        return $this->chart('bar', $summary->map(fn (array $row) => $row['blood_type']->code)->values()->all(), $datasets,
            __('dashboard.charts.stock_summary', ['total' => $total]), stacked: true);
    }

    /**
     * @return array<string, mixed>
     */
    private function donationsPerMonthChart(): array
    {
        $start = CarbonImmutable::now()->startOfMonth()->subMonths(11);
        $months = [];
        for ($i = 0; $i < 12; $i++) {
            $months[$start->addMonths($i)->format('Y-m')] = 0;
        }

        Donation::where('donated_at', '>=', $start)->pluck('donated_at')
            ->each(function ($date) use (&$months): void {
                $key = $date->format('Y-m');
                if (array_key_exists($key, $months)) {
                    $months[$key]++;
                }
            });

        $labels = array_map(fn (string $month) => CarbonImmutable::createFromFormat('Y-m-d', $month.'-01')->translatedFormat('M Y'), array_keys($months));

        return $this->chart('line', $labels, [['label' => __('dashboard.charts.donations'), 'data' => array_values($months)]],
            __('dashboard.charts.donations_per_month_summary', ['total' => array_sum($months), 'max' => max($months)]));
    }

    /**
     * @return array<string, mixed>
     */
    private function requestsByStatusChart(): array
    {
        $counts = BloodRequest::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $statuses = BloodRequestStatus::cases();

        return $this->chart('doughnut',
            array_map(fn (BloodRequestStatus $status) => $status->label(), $statuses),
            [['label' => __('dashboard.charts.requests'), 'data' => array_map(fn (BloodRequestStatus $status) => (int) ($counts[$status->value] ?? 0), $statuses)]],
            __('dashboard.charts.requests_by_status_summary', ['total' => $counts->sum()]));
    }

    /**
     * @return array<string, mixed>
     */
    private function donorsByTypeChart(): array
    {
        $counts = Donor::query()->selectRaw('blood_type_id, count(*) as total')->groupBy('blood_type_id')->pluck('total', 'blood_type_id');
        $types = BloodType::orderBy('id')->pluck('code', 'id');

        $labels = [...$types->values()->all(), __('donors.unknown')];
        $data = [...$types->keys()->map(fn (int $id) => (int) ($counts[$id] ?? 0))->all(), (int) ($counts[''] ?? 0)];

        return $this->chart('pie', $labels, [['label' => __('dashboard.charts.donors'), 'data' => $data]],
            __('dashboard.charts.donors_by_type_summary', ['total' => array_sum($data)]));
    }

    /**
     * The donor's donations per year, for the last five years.
     *
     * @return array<string, mixed>
     */
    private function donationsPerYearChart(Donor $donor): array
    {
        $firstYear = (int) now()->year - 4;
        $years = array_fill_keys(range($firstYear, (int) now()->year), 0);

        $donor->donations()
            ->whereIn('status', DonationStatus::countingForInterval())
            ->where('donated_at', '>=', now()->setDate($firstYear, 1, 1)->startOfDay())
            ->pluck('donated_at')
            ->each(function ($date) use (&$years): void {
                $years[(int) $date->format('Y')]++;
            });

        return $this->chart('bar', array_map('strval', array_keys($years)),
            [['label' => __('dashboard.charts.my_donations'), 'data' => array_values($years)]],
            __('dashboard.charts.donations_per_year_summary', ['total' => array_sum($years)]));
    }

    /**
     * @return list<array{blood_type: string, component: string, count: int}>
     */
    private function lowStock(): array
    {
        return array_map(fn (array $item) => [
            'blood_type' => $item['blood_type'],
            'component' => $item['component']->label(),
            'count' => $item['count'],
        ], $this->inventory->lowStock());
    }

    /**
     * @return array<string, mixed>
     */
    private function requestRow(BloodRequest $request): array
    {
        return [
            'id' => $request->id,
            'request_code' => $request->request_code,
            'hospital' => $request->hospital->name,
            'blood_type' => $request->bloodType->code,
            'component' => $request->component->label(),
            'urgency' => $request->urgency->value,
            'status' => $request->status->value,
            'needed_by' => $request->needed_by->format('Y-m-d'),
        ];
    }

    /**
     * @param  list<string>  $labels
     * @param  list<array{label: string, data: list<int>}>  $datasets
     * @return array{type: string, labels: list<string>, datasets: list<array{label: string, data: list<int>}>, stacked: bool, summary: string}
     */
    private function chart(string $type, array $labels, array $datasets, string $summary, bool $stacked = false): array
    {
        return compact('type', 'labels', 'datasets', 'stacked', 'summary');
    }

    /**
     * @return array{label: string, value: int, icon: string, url: string|null}
     */
    private function card(string $labelKey, int $value, string $icon, ?string $url = null): array
    {
        return ['label' => __($labelKey), 'value' => $value, 'icon' => $icon, 'url' => $url];
    }

    private function expiringDays(): int
    {
        return (int) config('bloodbank.expiring_soon_days');
    }

    /**
     * Cache per language, because the chart labels are translated.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function cached(string $key, callable $callback): mixed
    {
        return Cache::remember('dashboard.'.$key.'.'.app()->getLocale(), self::CACHE_SECONDS, $callback);
    }
}
