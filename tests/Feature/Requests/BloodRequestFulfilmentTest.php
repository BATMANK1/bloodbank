<?php

namespace Tests\Feature\Requests;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\User;
use App\Services\BloodRequestService;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Fulfilment rules of SPEC §5, through the service and over HTTP.
 */
class BloodRequestFulfilmentTest extends TestCase
{
    use RefreshDatabase;

    private User $technician;

    private BloodRequestService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->technician = $this->userWithRole('technician');
        $this->service = app(BloodRequestService::class);
    }

    private function request(string $type, int $units, array $attributes = [], BloodComponent $component = BloodComponent::RedCells): BloodRequest
    {
        return BloodRequest::factory()->approved()->create([
            'blood_type_id' => BloodType::where('code', $type)->value('id'),
            'component' => $component,
            'units_requested' => $units,
            ...$attributes,
        ]);
    }

    private function unit(string $type, int $expiresInDays, BloodComponent $component = BloodComponent::RedCells): BloodUnit
    {
        return BloodUnit::factory()->of($component, $type)->expiresInDays($expiresInDays)->create();
    }

    public function test_exact_type_comes_first_then_the_earliest_expiry(): void
    {
        $oNegativeSoon = $this->unit('O-', 2);
        $aPositiveLate = $this->unit('A+', 30);
        $aPositiveSoon = $this->unit('A+', 10);
        $aNegative = $this->unit('A-', 5);

        $request = $this->request('A+', 3);

        $this->assertSame(
            [$aPositiveSoon->id, $aPositiveLate->id, $oNegativeSoon->id],
            $this->service->preview($request)->pluck('id')->all(),
        );

        $this->assertCount(3, $this->service->fulfil($request, $this->technician));

        $request->refresh();
        $this->assertSame(BloodRequestStatus::Fulfilled, $request->status);
        $this->assertNotNull($request->fulfilled_at);
        $this->assertEqualsCanonicalizing([$aPositiveSoon->id, $aPositiveLate->id, $oNegativeSoon->id], $request->bloodUnits()->pluck('id')->all());
        $this->assertSame(BloodUnitStatus::Available, $aNegative->fresh()->status);

        $issued = $aPositiveSoon->fresh();
        $this->assertSame(BloodUnitStatus::Issued, $issued->status);
        $this->assertSame($request->id, $issued->blood_request_id);
        $this->assertNotNull($issued->issued_at);
    }

    public function test_incompatible_units_and_other_components_are_never_issued(): void
    {
        $bPositive = $this->unit('B+', 5);
        $abNegative = $this->unit('AB-', 5);
        $aPositivePlasma = $this->unit('A+', 5, BloodComponent::Plasma);
        $expired = BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->create(['expires_at' => now()->subHour()]);
        $reserved = BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->create(['status' => BloodUnitStatus::Reserved]);

        $request = $this->request('A+', 4);

        $this->assertTrue($this->service->preview($request)->isEmpty());
        $this->expectException(ValidationException::class);

        try {
            $this->service->fulfil($request, $this->technician);
        } finally {
            foreach ([$bPositive, $abNegative, $aPositivePlasma, $expired, $reserved] as $unit) {
                $this->assertNull($unit->fresh()->blood_request_id);
            }
            $this->assertSame(BloodRequestStatus::Approved, $request->fresh()->status);
        }
    }

    public function test_plasma_uses_the_plasma_compatibility_table(): void
    {
        $abPlasma = $this->unit('AB+', 5, BloodComponent::Plasma);
        $oPlasma = $this->unit('O+', 5, BloodComponent::Plasma);

        $request = $this->request('A+', 2, component: BloodComponent::Plasma);

        $this->assertCount(1, $this->service->fulfil($request, $this->technician));
        $this->assertSame($request->id, $abPlasma->fresh()->blood_request_id);
        $this->assertNull($oPlasma->fresh()->blood_request_id);
    }

    public function test_not_enough_units_gives_a_partial_fulfilment_that_can_be_completed_later(): void
    {
        $this->unit('O+', 5);
        $request = $this->request('O+', 3);

        $this->assertCount(1, $this->service->fulfil($request, $this->technician));
        $request->refresh();
        $this->assertSame(BloodRequestStatus::PartiallyFulfilled, $request->status);
        $this->assertNull($request->fulfilled_at);

        $this->unit('O-', 5);
        $this->unit('O-', 6);
        $this->unit('O-', 7);

        $this->assertCount(2, $this->service->fulfil($request, $this->technician));
        $this->assertSame(BloodRequestStatus::Fulfilled, $request->fresh()->status);
        $this->assertSame(3, $request->bloodUnits()->count());
        $this->assertSame(1, BloodUnit::where('status', BloodUnitStatus::Available)->count());
    }

    public function test_two_fulfilments_never_issue_the_same_unit(): void
    {
        $units = collect([$this->unit('O-', 3), $this->unit('O-', 4), $this->unit('O-', 5)]);
        $this->assertCount(3, $units);
        $first = $this->request('O-', 2);
        $second = $this->request('O-', 2);

        $this->service->fulfil($first, $this->technician);
        $this->service->fulfil($second, $this->technician);

        $this->assertSame(2, $first->bloodUnits()->count());
        $this->assertSame(1, $second->bloodUnits()->count());
        $this->assertSame(0, $first->bloodUnits()->whereIn('id', $second->bloodUnits()->pluck('id'))->count());
        $this->assertSame(BloodRequestStatus::PartiallyFulfilled, $second->fresh()->status);
    }

    public function test_a_pending_normal_request_cannot_be_fulfilled(): void
    {
        $this->unit('O+', 5);
        $request = $this->request('O+', 1, ['status' => BloodRequestStatus::Pending, 'approved_by' => null, 'approved_at' => null]);

        $this->actingAs($this->technician)
            ->post(route('blood-requests.fulfil', $request))
            ->assertForbidden();

        $this->expectException(ValidationException::class);
        $this->service->fulfil($request, $this->technician);
    }

    public function test_a_pending_emergency_request_is_auto_approved_when_fulfilled(): void
    {
        $this->unit('B+', 5);
        $request = BloodRequest::factory()->emergency()->create([
            'blood_type_id' => BloodType::where('code', 'B+')->value('id'),
            'units_requested' => 1,
        ]);

        $this->actingAs($this->technician)
            ->post(route('blood-requests.fulfil', $request))
            ->assertRedirect(route('blood-requests.show', $request));

        $request->refresh();
        $this->assertSame(BloodRequestStatus::Fulfilled, $request->status);
        $this->assertSame($this->technician->id, $request->approved_by);
        $this->assertNotNull($request->approved_at);
        $this->assertStringContainsString($this->technician->name, $request->notes);
    }

    public function test_a_fulfilled_request_cannot_be_cancelled_or_fulfilled_again(): void
    {
        $request = $this->request('O+', 1, ['status' => BloodRequestStatus::Fulfilled]);

        $this->actingAs($this->technician);
        $this->patch(route('blood-requests.cancel', $request))->assertForbidden();
        $this->get(route('blood-requests.preview', $request))->assertForbidden();

        $this->expectException(ValidationException::class);
        $this->service->cancel($request);
    }

    public function test_the_preview_page_lists_the_units_and_asks_to_confirm(): void
    {
        $unit = $this->unit('O+', 5);
        $request = $this->request('O+', 2);

        $this->actingAs($this->technician)
            ->get(route('blood-requests.preview', $request))
            ->assertOk()
            ->assertSee($unit->unit_number)
            ->assertSee(__('blood_requests.preview_partial', ['found' => 1, 'remaining' => 2]))
            ->assertSee(__('blood_requests.confirm_issue', ['count' => 1]));

        $this->assertSame(BloodUnitStatus::Available, $unit->fresh()->status);
    }

    public function test_the_issue_slip_lists_the_issued_units(): void
    {
        $unit = $this->unit('O+', 5);
        $request = $this->request('O+', 1);
        $this->service->fulfil($request, $this->technician);

        $this->actingAs($this->technician)
            ->get(route('blood-requests.slip', $request))
            ->assertOk()
            ->assertSee(__('blood_requests.slip_title'))
            ->assertSee($unit->unit_number)
            ->assertSee($request->request_code);
    }
}
