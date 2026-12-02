<?php

namespace Tests\Feature\Api;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Models\BloodDrive;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Hospital;
use Laravel\Sanctum\Sanctum;

/**
 * Hospital requests over the API, plus blood types, drives, hospitals and the dashboard.
 */
class BloodRequestApiTest extends ApiTestCase
{
    public function test_a_technician_creates_and_reads_a_request(): void
    {
        $hospital = Hospital::factory()->create();
        $this->actingAsRole('technician');

        $id = $this->postJson('/api/v1/blood-requests', [
            'hospital_id' => $hospital->id,
            'blood_type_id' => BloodType::where('code', 'A+')->value('id'),
            'component' => 'red_cells',
            'units_requested' => 2,
            'urgency' => 'urgent',
            'needed_by' => today()->addDay()->toDateString(),
        ])
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'pending')
            ->assertJsonPath('data.hospital.code', $hospital->code)
            ->assertJsonPath('data.units_issued', 0)
            ->json('data.id');

        $this->getJson('/api/v1/blood-requests?status=pending')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/v1/blood-requests/$id")->assertOk()->assertJsonPath('data.blood_type', 'A+');

        $this->postJson('/api/v1/blood-requests', ['units_requested' => 0, 'urgency' => 'now'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['hospital_id', 'units_requested', 'urgency', 'needed_by']);
    }

    public function test_only_users_with_requests_approve_can_approve_or_reject(): void
    {
        $first = BloodRequest::factory()->create(['status' => BloodRequestStatus::Pending]);
        $second = BloodRequest::factory()->create(['status' => BloodRequestStatus::Pending]);

        $this->actingAsRole('technician');
        $this->postJson("/api/v1/blood-requests/{$first->id}/approve")->assertForbidden();

        $admin = $this->actingAsRole('admin');
        $this->postJson("/api/v1/blood-requests/{$first->id}/approve")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'approved')
            ->assertJsonPath('data.approved_by', $admin->name);

        $this->postJson("/api/v1/blood-requests/{$second->id}/reject")->assertUnprocessable()->assertJsonValidationErrors('rejection_reason');
        $this->postJson("/api/v1/blood-requests/{$second->id}/reject", ['rejection_reason' => 'Duplicate'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'rejected')
            ->assertJsonPath('data.rejection_reason', 'Duplicate');

        $this->postJson("/api/v1/blood-requests/{$second->id}/approve")->assertForbidden(); // the policy also checks the status
    }

    public function test_fulfil_returns_the_issued_units(): void
    {
        $request = BloodRequest::factory()->approved()->create([
            'blood_type_id' => BloodType::where('code', 'A+')->value('id'),
            'component' => BloodComponent::RedCells,
            'units_requested' => 3,
        ]);
        $exact = BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->expiresInDays(10)->create();
        $compatible = BloodUnit::factory()->of(BloodComponent::RedCells, 'O-')->expiresInDays(5)->create();

        $this->actingAsRole('technician');

        $this->postJson("/api/v1/blood-requests/{$request->id}/fulfil")
            ->assertOk()
            ->assertJsonCount(2, 'issued_units')
            ->assertJsonPath('data.status.value', 'partially_fulfilled')
            ->assertJsonPath('data.units_issued', 2)
            ->assertJsonFragment(['unit_number' => $exact->unit_number])
            ->assertJsonFragment(['unit_number' => $compatible->unit_number]);

        $this->postJson("/api/v1/blood-requests/{$request->id}/fulfil")
            ->assertUnprocessable()
            ->assertJsonPath('errors.request.0', __('blood_requests.errors.no_units'));
    }

    public function test_donors_get_403_on_request_endpoints(): void
    {
        $request = BloodRequest::factory()->create();
        $this->actingAsRole('donor');

        $this->getJson('/api/v1/blood-requests')->assertForbidden();
        $this->getJson("/api/v1/blood-requests/{$request->id}")->assertForbidden();
        $this->postJson('/api/v1/blood-requests', [])->assertForbidden();
        $this->postJson("/api/v1/blood-requests/{$request->id}/fulfil")->assertForbidden();
        $this->getJson('/api/v1/hospitals')->assertForbidden();
    }

    public function test_blood_types_come_with_compatibility(): void
    {
        $this->actingAsRole('donor');

        $types = collect($this->getJson('/api/v1/blood-types')->assertOk()->assertJsonCount(8, 'data')->json('data'))->keyBy('code');

        $this->assertCount(8, $types['O-']['can_donate_to']['red_cells']);
        $this->assertSame(['AB+'], $types['AB+']['can_donate_to']['red_cells']);
        $this->assertEqualsCanonicalizing(['A+', 'A-', 'O+', 'O-'], $types['A+']['can_donate_to']['plasma']);
    }

    public function test_blood_drives_lists_upcoming_ones_with_free_places(): void
    {
        $upcoming = BloodDrive::factory()->active()->create(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(2), 'capacity' => 20]);
        BloodDrive::factory()->completed()->create();
        $this->actingAsRole('donor');

        $this->getJson('/api/v1/blood-drives')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $upcoming->id)
            ->assertJsonPath('data.0.places_left', 20)
            ->assertJsonPath('data.0.status.value', 'active');
    }

    public function test_hospitals_list_for_staff(): void
    {
        Hospital::factory()->count(2)->create();
        Hospital::factory()->inactive()->create();
        $this->actingAsRole('technician');

        $this->getJson('/api/v1/hospitals')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_the_dashboard_matches_the_role(): void
    {
        $this->actingAsRole('admin');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('type', 'admin')->assertJsonStructure(['data' => ['cards', 'charts', 'low_stock']]);

        $this->actingAsRole('technician');
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('type', 'technician');

        $donor = $this->donorUser();
        Sanctum::actingAs($donor);
        $this->getJson('/api/v1/dashboard')->assertOk()->assertJsonPath('type', 'donor')->assertJsonPath('data.eligibility.eligible', true);
    }
}
