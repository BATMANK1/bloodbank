<?php

namespace Tests\Feature\Api;

use App\Enums\AppointmentStatus;
use App\Enums\BloodComponent;
use App\Enums\DonationStatus;
use App\Models\Appointment;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;

/**
 * Staff appointments, donations, screening and inventory endpoints.
 */
class StaffWorkflowApiTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function vitals(array $overrides = []): array
    {
        return [
            'donation_type' => 'whole_blood',
            'hemoglobin' => 14.2,
            'systolic' => 120,
            'diastolic' => 80,
            'pulse' => 72,
            'temperature' => 36.8,
            'weight_kg' => 70,
            ...$overrides,
        ];
    }

    public function test_staff_list_appointments_by_date_and_status_and_confirm_one(): void
    {
        $today = Appointment::factory()->create(['scheduled_at' => today()->setTime(9, 0), 'status' => AppointmentStatus::Pending]);
        Appointment::factory()->create(['scheduled_at' => today()->addDays(3)->setTime(9, 0), 'status' => AppointmentStatus::Pending]);
        Appointment::factory()->cancelled()->create(['scheduled_at' => today()->setTime(11, 0)]);

        $this->actingAsRole('technician');

        $this->getJson('/api/v1/appointments?date='.today()->toDateString().'&status=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $today->id)
            ->assertJsonPath('data.0.donor.donor_code', $today->donor->donor_code);

        $this->getJson('/api/v1/appointments?date=tomorrow&status=lost')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date', 'status']);

        $this->patchJson("/api/v1/appointments/{$today->id}/status", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status.value', 'confirmed');

        $this->patchJson("/api/v1/appointments/{$today->id}/status", ['status' => 'completed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_a_service_rule_comes_back_as_422(): void
    {
        $future = Appointment::factory()->create(['scheduled_at' => now()->addDays(2), 'status' => AppointmentStatus::Confirmed]);
        $this->actingAsRole('technician');

        $this->patchJson("/api/v1/appointments/{$future->id}/status", ['status' => 'no_show'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.appointment.0', __('appointments.errors.no_show_future'));
    }

    public function test_donors_cannot_use_staff_appointment_and_donation_endpoints(): void
    {
        $appointment = Appointment::factory()->create();
        $donation = Donation::factory()->create();
        $this->actingAsRole('donor');

        $this->getJson('/api/v1/appointments')->assertForbidden();
        $this->patchJson("/api/v1/appointments/{$appointment->id}/status", ['status' => 'confirmed'])->assertForbidden();
        $this->getJson('/api/v1/donations')->assertForbidden();
        $this->postJson('/api/v1/donations', $this->vitals(['donor_id' => $appointment->donor_id]))->assertForbidden();
        $this->postJson("/api/v1/donations/{$donation->id}/screening", ['blood_type_id' => 1])->assertForbidden();
        $this->getJson('/api/v1/inventory/summary')->assertForbidden();
        $this->getJson('/api/v1/blood-units')->assertForbidden();
    }

    public function test_record_a_donation_then_screen_it_into_units(): void
    {
        $donor = Donor::factory()->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70, 'gender' => 'male']);
        $this->actingAsRole('technician');

        $donationId = $this->postJson('/api/v1/donations', $this->vitals(['donor_id' => $donor->id]))
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'collected')
            ->assertJsonPath('data.vitals.hemoglobin', 14.2)
            ->json('data.id');

        $this->getJson('/api/v1/donations?status=collected')->assertOk()->assertJsonCount(1, 'data');

        $this->postJson("/api/v1/donations/$donationId/screening", [
            'blood_type_id' => BloodType::where('code', 'B+')->value('id'),
            'separate' => true,
        ])
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'approved')
            ->assertJsonPath('data.screening.result.value', 'passed')
            ->assertJsonCount(3, 'data.units')
            ->assertJsonPath('data.units.0.blood_type', 'B+');

        $this->postJson("/api/v1/donations/$donationId/screening", ['blood_type_id' => 1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('donation');

        $this->postJson('/api/v1/donations', ['donor_id' => 99999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['donor_id', 'hemoglobin', 'donation_type']);
    }

    public function test_a_refused_donation_is_422_with_the_reasons(): void
    {
        $donor = Donor::factory()->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70, 'gender' => 'female']);
        $this->actingAsRole('technician');

        $this->postJson('/api/v1/donations', $this->vitals(['donor_id' => $donor->id, 'hemoglobin' => 11.0]))
            ->assertUnprocessable()
            ->assertJsonPath('message', __('api.errors.donation_refused'))
            ->assertJsonPath('deferred', true)
            ->assertJsonStructure(['errors' => ['donor' => [0]]]);

        $this->assertSame(0, Donation::count());
        $this->assertNotNull($donor->fresh()->deferred_until);
    }

    public function test_stock_summary_and_unit_filters(): void
    {
        BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->expiresInDays(3)->create();
        BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->expiresInDays(30)->create();
        BloodUnit::factory()->of(BloodComponent::Plasma, 'O-')->expiresInDays(200)->create();

        $this->actingAsRole('technician');

        $summary = $this->getJson('/api/v1/inventory/summary')
            ->assertOk()
            ->assertJsonCount(8, 'data')
            ->assertJsonPath('meta.low_stock_threshold', 5)
            ->json('data');

        $aPositive = collect($summary)->firstWhere('blood_type', 'A+');
        $redCells = collect($aPositive['components'])->firstWhere('component.value', 'red_cells');
        $this->assertSame(['available' => 2, 'low' => true], ['available' => $redCells['available'], 'low' => $redCells['low']]);

        $this->getJson('/api/v1/blood-units?blood_type='.urlencode('A+').'&expiring_within=7')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.component.value', 'red_cells');

        $this->getJson('/api/v1/blood-units?component=plasma&status=available')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/blood-units?component=blood&expiring_within=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['component', 'expiring_within']);
    }

    public function test_the_donation_list_shows_vitals_to_staff(): void
    {
        Donation::factory()->create(['status' => DonationStatus::Collected]);
        $this->actingAsRole('admin');

        $this->getJson('/api/v1/donations')
            ->assertOk()
            ->assertJsonStructure(['data' => [['id', 'donor' => ['donor_code'], 'vitals' => ['hemoglobin']]]]);
    }
}
