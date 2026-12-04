<?php

namespace Tests\Feature\Api;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\Donation;
use Carbon\CarbonImmutable;
use Laravel\Sanctum\Sanctum;

/**
 * /me/... endpoints: a donor only ever gets their own data.
 */
class MyAccountApiTest extends ApiTestCase
{
    public function test_a_donor_sees_their_own_eligibility(): void
    {
        $user = $this->donorUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/me/eligibility')
            ->assertOk()
            ->assertJsonPath('data.donor_code', $user->donor->donor_code)
            ->assertJsonPath('data.eligible', true)
            ->assertJsonPath('data.reasons', []);
    }

    public function test_a_recent_donation_makes_the_donor_not_eligible_with_a_date(): void
    {
        $user = $this->donorUser();
        Donation::factory()->for($user->donor)->approved()->daysAgo(20)->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/me/eligibility')->assertOk()->assertJsonPath('data.eligible', false);

        $this->assertNotEmpty($response->json('data.reasons'));
        $this->assertSame(now()->subDays(20)->addDays(90)->toDateString(), $response->json('data.next_eligible_date'));
    }

    public function test_staff_get_403_on_the_donor_endpoints(): void
    {
        $this->actingAsRole('technician');

        $this->getJson('/api/v1/me/eligibility')->assertForbidden();
        $this->getJson('/api/v1/me/donations')->assertForbidden();
        $this->getJson('/api/v1/me/appointments')->assertForbidden();
        $this->postJson('/api/v1/me/appointments', ['scheduled_at' => now()->addWeek()->toIso8601String()])->assertForbidden();
    }

    public function test_my_donations_lists_only_own_donations_without_lab_details(): void
    {
        $user = $this->donorUser();
        $mine = Donation::factory()->for($user->donor)->rejected()->daysAgo(200)->create();
        $other = Donation::factory()->for($this->donorUser()->donor)->approved()->daysAgo(10)->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/me/donations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $mine->id)
            ->assertJsonPath('data.0.status.value', 'rejected')
            ->assertJsonPath('data.0.message', __('donations.status_for_donor.rejected'))
            ->assertJsonMissingPath('data.0.vitals')
            ->assertJsonMissingPath('data.0.screening')
            ->assertJsonStructure(['data', 'links', 'meta']);

        $this->assertNotContains($other->id, array_column($response->json('data'), 'id'));
    }

    public function test_a_donor_books_lists_and_cancels_an_appointment(): void
    {
        $user = $this->donorUser();
        $drive = BloodDrive::factory()->active()->create(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(10), 'capacity' => 10]);
        Sanctum::actingAs($user);

        $when = now()->addDays(3)->setTime(10, 0);
        $id = $this->postJson('/api/v1/me/appointments', ['scheduled_at' => $when->format('Y-m-d H:i'), 'blood_drive_id' => $drive->id])
            ->assertCreated()
            ->assertJsonPath('data.status.value', 'pending')
            ->assertJsonPath('data.blood_drive.id', $drive->id)
            ->assertJsonPath('data.scheduled_at', $when->toIso8601String())
            ->json('data.id');

        $this->getJson('/api/v1/me/appointments')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $id);

        $this->postJson('/api/v1/me/appointments', ['scheduled_at' => now()->addDays(5)->format('Y-m-d H:i')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('scheduled_at');

        $this->deleteJson("/api/v1/me/appointments/$id")
            ->assertOk()
            ->assertJsonPath('data.status.value', 'cancelled');
    }

    public function test_a_main_centre_appointment_shows_the_main_centre_as_its_place(): void
    {
        $user = $this->donorUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me/appointments', ['scheduled_at' => now()->addDays(3)->setTime(10, 0)->format('Y-m-d H:i')])
            ->assertCreated()
            ->assertJsonPath('data.place', __('appointments.main_centre'))
            ->assertJsonPath('data.blood_drive', null);

        $this->getJson('/api/v1/me/appointments')
            ->assertOk()
            ->assertJsonPath('data.0.place', __('appointments.main_centre'));
    }

    public function test_a_booking_sent_in_utc_is_stored_and_returned_in_riyadh_time(): void
    {
        Sanctum::actingAs($this->donorUser());
        $this->travelTo(CarbonImmutable::parse('2026-12-02 12:00', 'Asia/Riyadh'));

        $this->postJson('/api/v1/me/appointments', ['scheduled_at' => '2026-12-05T07:00:00Z'])
            ->assertCreated()
            ->assertJsonPath('data.scheduled_at', '2026-12-05T10:00:00+03:00');

        $this->assertDatabaseHas('appointments', ['scheduled_at' => '2026-12-05 10:00:00']);
    }

    public function test_booking_validation_errors_are_422(): void
    {
        Sanctum::actingAs($this->donorUser());

        $this->postJson('/api/v1/me/appointments', ['scheduled_at' => now()->subDay()->format('Y-m-d H:i'), 'blood_drive_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['scheduled_at', 'blood_drive_id']);
    }

    public function test_a_donor_cannot_cancel_another_donors_appointment(): void
    {
        $other = $this->donorUser();
        $appointment = Appointment::factory()->for($other->donor)->create([
            'scheduled_at' => now()->addDays(2),
            'status' => AppointmentStatus::Pending,
        ]);

        Sanctum::actingAs($this->donorUser());

        $this->deleteJson("/api/v1/me/appointments/{$appointment->id}")->assertForbidden();
        $this->assertSame(AppointmentStatus::Pending, $appointment->fresh()->status);
    }
}
