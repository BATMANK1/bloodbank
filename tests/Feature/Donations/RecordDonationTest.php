<?php

namespace Tests\Feature\Donations;

use App\Enums\AppointmentStatus;
use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Enums\Gender;
use App\Models\Appointment;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecordDonationTest extends TestCase
{
    use RefreshDatabase;

    private User $technician;

    private Donor $donor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->technician = $this->userWithRole('technician');
        $this->donor = Donor::factory()->create(['gender' => Gender::Female, 'date_of_birth' => '1990-01-01', 'weight_kg' => 60]);
    }

    /**
     * @return array<string, mixed>
     */
    private function vitals(array $overrides = []): array
    {
        return [
            'donor_id' => $this->donor->id,
            'donation_type' => 'whole_blood',
            'hemoglobin' => '13.4',
            'systolic' => '120',
            'diastolic' => '80',
            'pulse' => '72',
            'temperature' => '36.8',
            'weight_kg' => '61',
            ...$overrides,
        ];
    }

    public function test_donors_cannot_open_the_staff_donation_pages(): void
    {
        $donation = Donation::factory()->for($this->donor)->create();

        $this->actingAs($this->userWithRole('donor'));
        $this->get(route('donations.index'))->assertForbidden();
        $this->get(route('donations.create'))->assertForbidden();
        $this->post(route('donations.store'), $this->vitals())->assertForbidden();
        $this->get(route('donations.show', $donation))->assertForbidden();
    }

    public function test_a_walk_in_donor_can_be_found_and_selected(): void
    {
        $this->actingAs($this->technician)
            ->get(route('donations.create', ['search' => $this->donor->donor_code]))
            ->assertOk()
            ->assertSee(route('donations.create', ['donor' => $this->donor->id]), false);

        $this->get(route('donations.create', ['donor' => $this->donor->id]))
            ->assertOk()
            ->assertSee('name="hemoglobin"', false)
            ->assertSee(__('eligibility.eligible'));
    }

    public function test_a_walk_in_donation_is_recorded_as_collected_with_the_default_volume(): void
    {
        $this->actingAs($this->technician)
            ->post(route('donations.store'), $this->vitals())
            ->assertRedirect();

        $donation = $this->donor->donations()->sole();
        $this->assertSame(DonationStatus::Collected, $donation->status);
        $this->assertSame(DonationType::WholeBlood, $donation->donation_type);
        $this->assertSame(450, $donation->volume_ml);
        $this->assertNull($donation->appointment_id);
        $this->assertSame($this->technician->id, $donation->technician_id);
        $this->assertSame('61.00', $this->donor->fresh()->weight_kg);
    }

    public function test_recording_from_a_confirmed_appointment_completes_it(): void
    {
        $appointment = Appointment::factory()->for($this->donor)->confirmed()->create(['scheduled_at' => now()]);

        $this->actingAs($this->technician)
            ->post(route('donations.store'), $this->vitals(['appointment_id' => $appointment->id, 'donation_type' => 'plasma']))
            ->assertRedirect();

        $this->assertSame(AppointmentStatus::Completed, $appointment->fresh()->status);
        $this->assertSame($appointment->id, $this->donor->donations()->sole()->appointment_id);
    }

    public function test_a_pending_appointment_or_another_donors_appointment_cannot_be_used(): void
    {
        $pending = Appointment::factory()->for($this->donor)->create();
        $other = Appointment::factory()->confirmed()->create();

        $this->actingAs($this->technician);
        $this->post(route('donations.store'), $this->vitals(['appointment_id' => $pending->id]))->assertSessionHasErrors('appointment_id');
        $this->post(route('donations.store'), $this->vitals(['appointment_id' => $other->id]))->assertSessionHasErrors('appointment_id');

        $this->assertSame(0, Donation::count());
    }

    public function test_low_hemoglobin_refuses_the_donation_and_defers_the_donor(): void
    {
        $this->actingAs($this->technician)
            ->post(route('donations.store'), $this->vitals(['hemoglobin' => '12.0']))
            ->assertRedirect()
            ->assertSessionHas('refusal', fn (array $refusal) => $refusal['deferred'] === true
                && str_contains(implode(' ', $refusal['reasons']), '12.5'));

        $this->assertSame(0, Donation::count());
        $this->donor->refresh();
        $this->assertSame(now()->addDays(30)->toDateString(), $this->donor->deferred_until->toDateString());
        $this->assertSame(__('donations.deferral_low_hemoglobin'), $this->donor->deferral_reason);
    }

    public function test_the_refusal_reasons_are_shown_on_the_form(): void
    {
        $this->actingAs($this->technician)
            ->withSession(['refusal' => ['reasons' => ['Hemoglobin 12.0 g/dL is too low.'], 'deferred' => true]])
            ->get(route('donations.create', ['donor' => $this->donor->id]))
            ->assertSee(__('donations.refused_title'))
            ->assertSee('Hemoglobin 12.0 g/dL is too low.')
            ->assertSee(__('donations.refused_deferred'));
    }

    public function test_a_donor_who_is_not_eligible_is_refused_without_a_new_deferral(): void
    {
        Donation::factory()->for($this->donor)->daysAgo(20)->create();

        $this->actingAs($this->technician)
            ->post(route('donations.store'), $this->vitals())
            ->assertSessionHas('refusal', fn (array $refusal) => $refusal['deferred'] === false);

        $this->assertSame(1, Donation::count());
        $this->assertNull($this->donor->fresh()->deferred_until);
    }

    public function test_vitals_are_validated(): void
    {
        $this->actingAs($this->technician)
            ->post(route('donations.store'), $this->vitals(['hemoglobin' => '', 'systolic' => '10', 'donation_type' => 'blood']))
            ->assertSessionHasErrors(['hemoglobin', 'systolic', 'donation_type']);
    }

    public function test_the_staff_list_filters_by_status_and_type(): void
    {
        $plasma = Donation::factory()->for($this->donor)->ofType(DonationType::Plasma)->approved()->create();
        $whole = Donation::factory()->for($this->donor)->create();

        $this->actingAs($this->technician);
        $ids = fn (array $query) => $this->get(route('donations.index', $query))->assertOk()->viewData('donations')->pluck('id')->all();

        $this->assertSame([$plasma->id], $ids(['type' => 'plasma']));
        $this->assertSame([$whole->id], $ids(['status' => 'collected']));
    }
}
