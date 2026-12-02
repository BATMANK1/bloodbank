<?php

namespace Database\Seeders;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\RequestUrgency;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Hospital;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;

/**
 * Thirty hospital requests. Past fulfilled and partially fulfilled requests
 * really issue units that were available at that moment, picked like the
 * fulfilment rule (compatible type, exact type first, earliest expiry), so
 * every issued unit belongs to a fulfilled or partially fulfilled request.
 */
class BloodRequestSeeder extends Seeder
{
    private int $adminId;

    /** @var list<int> */
    private array $technicianIds = [];

    /** @var list<int> */
    private array $hospitalIds = [];

    public function run(): void
    {
        $this->adminId = User::where('email', 'admin@bloodbank.test')->value('id');
        $this->technicianIds = User::role('technician')->pluck('id')->all();
        $this->hospitalIds = Hospital::active()->pluck('id')->all();

        $this->seedPastRequests();
        $this->seedOpenRequests();
    }

    /**
     * 14 fulfilled, 3 partially fulfilled, 3 rejected and 2 cancelled requests,
     * all older than 45 days so today's stock is left for the demo.
     */
    private function seedPastRequests(): void
    {
        $kinds = [
            ...array_fill(0, 14, BloodRequestStatus::Fulfilled),
            ...array_fill(0, 3, BloodRequestStatus::PartiallyFulfilled),
            ...array_fill(0, 3, BloodRequestStatus::Rejected),
            ...array_fill(0, 2, BloodRequestStatus::Cancelled),
        ];
        shuffle($kinds);

        $days = fake()->randomElements(range(46, 340), count($kinds));
        rsort($days);

        foreach ($kinds as $index => $status) {
            $at = now()->toImmutable()->subDays($days[$index])->setTime(14, 0);

            match ($status) {
                BloodRequestStatus::Fulfilled, BloodRequestStatus::PartiallyFulfilled => $this->createIssuedRequest($at, $status),
                default => $this->createClosedRequest($at, $status),
            };
        }
    }

    /**
     * Pick a unit that was in stock at that moment and build a request it can
     * serve, then issue compatible units for it.
     */
    private function createIssuedRequest(CarbonImmutable $at, BloodRequestStatus $status): void
    {
        $sample = $this->unitsInStockAt($at)->inRandomOrder()->first();

        if ($sample === null) {
            $this->createClosedRequest($at, BloodRequestStatus::Cancelled);

            return;
        }

        $recipientType = BloodType::findOrFail($sample->blood_type_id);
        $compatibleTypeIds = $recipientType->compatibleDonorTypeIds($sample->component->componentGroup());

        $units = $this->unitsInStockAt($at)
            ->where('component', $sample->component)
            ->whereIn('blood_type_id', $compatibleTypeIds)
            ->orderByRaw('blood_type_id = ? desc', [$recipientType->id])
            ->orderBy('expires_at')
            ->limit($status === BloodRequestStatus::Fulfilled ? fake()->numberBetween(1, 3) : 3)
            ->get();

        $urgency = fake()->randomElement([RequestUrgency::Normal, RequestUrgency::Normal, RequestUrgency::Urgent, RequestUrgency::Emergency]);
        $emergency = $urgency === RequestUrgency::Emergency;
        $issuer = fake()->randomElement($this->technicianIds);

        $request = $this->createRequest($at, [
            'blood_type_id' => $recipientType->id,
            'component' => $sample->component,
            'units_requested' => $status === BloodRequestStatus::Fulfilled ? $units->count() : $units->count() + fake()->numberBetween(1, 2),
            'urgency' => $urgency,
            'status' => $status,
            'approved_by' => $emergency ? $issuer : $this->adminId,
            'approved_at' => $emergency ? $at : $at->subHours(3),
            'fulfilled_at' => $status === BloodRequestStatus::Fulfilled ? $at : null,
            'notes' => $emergency ? 'Emergency: auto-approved at fulfilment.' : null,
        ]);

        foreach ($units as $unit) {
            $unit->update([
                'status' => BloodUnitStatus::Issued,
                'blood_request_id' => $request->id,
                'issued_at' => $at,
            ]);
        }
    }

    private function createClosedRequest(CarbonImmutable $at, BloodRequestStatus $status): void
    {
        $rejected = $status === BloodRequestStatus::Rejected;

        $this->createRequest($at, [
            'blood_type_id' => BloodType::inRandomOrder()->value('id'),
            'component' => fake()->randomElement([BloodComponent::RedCells, BloodComponent::Plasma]),
            'units_requested' => fake()->numberBetween(1, 4),
            'urgency' => RequestUrgency::Normal,
            'status' => $status,
            'rejection_reason' => $rejected ? fake()->randomElement(['Duplicate request', 'Patient reference missing', 'Request sent to the wrong blood bank']) : null,
            'notes' => $rejected ? null : 'Cancelled by the hospital: patient transferred.',
        ]);
    }

    /**
     * Five pending (two of them emergencies) and three approved requests from
     * the last two days, waiting for staff.
     */
    private function seedOpenRequests(): void
    {
        // [blood type, component, units, urgency, status]
        $open = [
            ['O+', BloodComponent::RedCells, 2, RequestUrgency::Normal, BloodRequestStatus::Pending],
            ['A+', BloodComponent::Plasma, 2, RequestUrgency::Normal, BloodRequestStatus::Pending],
            ['B+', BloodComponent::RedCells, 1, RequestUrgency::Urgent, BloodRequestStatus::Pending],
            ['AB-', BloodComponent::RedCells, 2, RequestUrgency::Emergency, BloodRequestStatus::Pending],
            ['O-', BloodComponent::RedCells, 1, RequestUrgency::Emergency, BloodRequestStatus::Pending],
            ['O+', BloodComponent::RedCells, 3, RequestUrgency::Normal, BloodRequestStatus::Approved],
            ['A+', BloodComponent::RedCells, 2, RequestUrgency::Urgent, BloodRequestStatus::Approved],
            ['O+', BloodComponent::Plasma, 1, RequestUrgency::Normal, BloodRequestStatus::Approved],
        ];

        foreach ($open as $index => [$code, $component, $units, $urgency, $status]) {
            $at = now()->toImmutable()->subHours(40 - $index * 4);
            $approved = $status === BloodRequestStatus::Approved;

            $this->createRequest($at, [
                'blood_type_id' => BloodType::where('code', $code)->value('id'),
                'component' => $component,
                'units_requested' => $units,
                'urgency' => $urgency,
                'status' => $status,
                'needed_by' => $urgency === RequestUrgency::Emergency ? $at->toDateString() : $at->addDays(3)->toDateString(),
                'approved_by' => $approved ? $this->adminId : null,
                'approved_at' => $approved ? $at->addHour() : null,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createRequest(CarbonImmutable $at, array $attributes): BloodRequest
    {
        $request = new BloodRequest([
            'request_code' => BloodRequest::nextRequestCode((int) $at->format('Y')),
            'hospital_id' => fake()->randomElement($this->hospitalIds),
            'patient_reference' => fake()->bothify('PT-####'),
            'needed_by' => $at->addDay()->toDateString(),
            'requested_by' => fake()->randomElement($this->technicianIds),
            ...$attributes,
        ]);

        $request->created_at = $at->subHours(6);
        $request->updated_at = $at;
        $request->save();

        return $request;
    }

    /**
     * Units that were available at a past moment.
     *
     * @return Builder<BloodUnit>
     */
    private function unitsInStockAt(CarbonImmutable $at)
    {
        return BloodUnit::query()
            ->where('status', BloodUnitStatus::Available)
            ->where('collected_at', '<=', $at->subDay())
            ->where('expires_at', '>', $at);
    }
}
