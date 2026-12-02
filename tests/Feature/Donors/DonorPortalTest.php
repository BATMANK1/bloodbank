<?php

namespace Tests\Feature\Donors;

use App\Enums\AppointmentStatus;
use App\Enums\DonationType;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorPortalTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Donor $donor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->user = $this->userWithRole('donor');
        $this->donor = Donor::factory()->for($this->user)->create([
            'date_of_birth' => '1990-01-01',
            'weight_kg' => 70,
            'national_id' => '1234567890',
        ]);
    }

    private function nextWeek(): string
    {
        return now()->addWeek()->setTime(10, 0)->format('Y-m-d H:i');
    }

    public function test_staff_cannot_use_the_donor_portal(): void
    {
        $this->actingAs($this->userWithRole('technician'));

        $this->get(route('my.profile.edit'))->assertForbidden();
        $this->get(route('my.eligibility'))->assertForbidden();
        $this->get(route('my.appointments.index'))->assertForbidden();
        $this->post(route('my.appointments.store'), ['scheduled_at' => $this->nextWeek()])->assertForbidden();
    }

    public function test_a_donor_role_without_a_donor_profile_gets_403(): void
    {
        $this->actingAs($this->userWithRole('donor'));

        $this->get(route('my.profile.edit'))->assertForbidden();
        $this->get(route('my.eligibility'))->assertForbidden();
        $this->get(route('my.appointments.create'))->assertForbidden();
    }

    public function test_the_donor_sees_and_edits_only_the_allowed_profile_fields(): void
    {
        $this->actingAs($this->user)
            ->get(route('my.profile.edit'))
            ->assertOk()
            ->assertSee($this->donor->donor_code)
            ->assertSee('name="phone"', false)
            ->assertDontSee('name="national_id"', false);

        $this->put(route('my.profile.update'), [
            'phone' => '0500000001',
            'city' => 'Taif',
            'address' => 'New street',
            'national_id' => '1111111111',
            'weight_kg' => 40,
        ])->assertRedirect(route('my.profile.edit'));

        $this->donor->refresh();
        $this->assertSame('Taif', $this->donor->city);
        $this->assertSame('New street', $this->donor->address);
        $this->assertSame('0500000001', $this->user->fresh()->phone);
        $this->assertSame('1234567890', $this->donor->national_id);
        $this->assertSame('70.00', $this->donor->weight_kg);
    }

    public function test_the_eligibility_page_shows_status_reasons_and_next_date(): void
    {
        $this->actingAs($this->user)->get(route('my.eligibility'))->assertOk()->assertSee(__('eligibility.eligible'));

        Donation::factory()->for($this->donor)->ofType(DonationType::WholeBlood)->daysAgo(30)->create();

        $this->get(route('my.eligibility'))
            ->assertOk()
            ->assertSee(__('eligibility.not_eligible'))
            ->assertSee('90 days must pass')
            ->assertSee(now()->subDays(30)->addDays(90)->format('Y-m-d'));
    }

    public function test_a_donor_can_book_at_the_main_centre(): void
    {
        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), ['scheduled_at' => $this->nextWeek(), 'notes' => 'Morning please'])
            ->assertRedirect(route('my.appointments.index'));

        $appointment = $this->donor->appointments()->sole();
        $this->assertSame(AppointmentStatus::Pending, $appointment->status);
        $this->assertNull($appointment->blood_drive_id);
        $this->assertSame('Morning please', $appointment->notes);
    }

    public function test_a_donor_can_book_at_an_active_drive_that_is_not_full(): void
    {
        $drive = BloodDrive::factory()->active()->create(['capacity' => 2]);

        $this->actingAs($this->user)
            ->get(route('my.appointments.create'))
            ->assertOk()
            ->assertSee($drive->title);

        $this->post(route('my.appointments.store'), [
            'scheduled_at' => now()->addDays(2)->setTime(11, 0)->format('Y-m-d H:i'),
            'blood_drive_id' => $drive->id,
        ])->assertRedirect(route('my.appointments.index'));

        $this->assertSame($drive->id, $this->donor->appointments()->sole()->blood_drive_id);
    }

    public function test_booking_fails_for_a_past_date(): void
    {
        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), ['scheduled_at' => now()->subHour()->format('Y-m-d H:i')])
            ->assertSessionHasErrors(['scheduled_at' => __('appointments.errors.past_date')]);

        $this->assertSame(0, Appointment::count());
    }

    public function test_booking_fails_when_the_donor_already_has_an_open_appointment(): void
    {
        Appointment::factory()->for($this->donor)->confirmed()->create();

        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), ['scheduled_at' => $this->nextWeek()])
            ->assertSessionHasErrors(['scheduled_at' => __('appointments.errors.already_booked')]);

        $this->assertSame(1, Appointment::count());
    }

    public function test_a_cancelled_appointment_does_not_block_a_new_booking(): void
    {
        Appointment::factory()->for($this->donor)->cancelled()->create();

        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), ['scheduled_at' => $this->nextWeek()])
            ->assertSessionHasNoErrors();
    }

    public function test_booking_fails_when_the_donor_will_not_be_eligible_on_that_date(): void
    {
        Donation::factory()->for($this->donor)->ofType(DonationType::WholeBlood)->daysAgo(10)->create();

        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), ['scheduled_at' => $this->nextWeek()])
            ->assertSessionHasErrors('scheduled_at');

        $this->assertStringContainsString('90 days must pass', session('errors')->first('scheduled_at'));
        $this->assertSame(0, Appointment::count());
    }

    public function test_booking_a_date_after_the_interval_works_even_if_not_eligible_today(): void
    {
        Donation::factory()->for($this->donor)->ofType(DonationType::Platelets)->daysAgo(2)->create();

        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), ['scheduled_at' => $this->nextWeek()])
            ->assertSessionHasNoErrors();
    }

    public function test_booking_fails_when_the_drive_is_full(): void
    {
        $drive = BloodDrive::factory()->active()->create(['capacity' => 1]);
        Appointment::factory()->for($drive)->create(['scheduled_at' => now()->addDay()]);

        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), [
                'scheduled_at' => now()->addDays(2)->setTime(11, 0)->format('Y-m-d H:i'),
                'blood_drive_id' => $drive->id,
            ])
            ->assertSessionHasErrors(['blood_drive_id' => __('appointments.errors.drive_full')]);

        $this->get(route('my.appointments.create'))->assertDontSee($drive->title);
    }

    public function test_booking_fails_for_a_drive_that_is_not_active_or_outside_its_hours(): void
    {
        $planned = BloodDrive::factory()->create();
        $active = BloodDrive::factory()->active()->create();

        $this->actingAs($this->user)
            ->post(route('my.appointments.store'), ['scheduled_at' => $planned->starts_at->copy()->addHour()->format('Y-m-d H:i'), 'blood_drive_id' => $planned->id])
            ->assertSessionHasErrors(['blood_drive_id' => __('appointments.errors.drive_not_active')]);

        $this->post(route('my.appointments.store'), ['scheduled_at' => $active->ends_at->copy()->addDays(3)->format('Y-m-d H:i'), 'blood_drive_id' => $active->id])
            ->assertSessionHasErrors('scheduled_at');

        $this->assertSame(0, Appointment::count());
    }

    public function test_a_donor_sees_only_their_own_appointments(): void
    {
        Appointment::factory()->for($this->donor)->create(['notes' => 'mine']);
        $other = Appointment::factory()->create();

        $appointments = $this->actingAs($this->user)->get(route('my.appointments.index'))->assertOk()->viewData('appointments');

        $this->assertSame(1, $appointments->total());
        $this->assertNotContains($other->id, $appointments->pluck('id'));
    }

    public function test_a_donor_can_cancel_their_own_future_appointment(): void
    {
        $appointment = Appointment::factory()->for($this->donor)->confirmed()->create();

        $this->actingAs($this->user)
            ->patch(route('my.appointments.cancel', $appointment))
            ->assertRedirect(route('my.appointments.index'));

        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
    }

    public function test_a_donor_gets_403_when_cancelling_another_donors_appointment(): void
    {
        $other = Appointment::factory()->create();

        $this->actingAs($this->user)
            ->patch(route('my.appointments.cancel', $other))
            ->assertForbidden();

        $this->assertSame(AppointmentStatus::Pending, $other->fresh()->status);
    }

    public function test_a_donor_cannot_cancel_a_past_or_completed_appointment(): void
    {
        $past = Appointment::factory()->for($this->donor)->create(['scheduled_at' => now()->subDay()]);
        $completed = Appointment::factory()->for($this->donor)->completed()->create();

        $this->actingAs($this->user);
        $this->patch(route('my.appointments.cancel', $past))->assertSessionHas('error');
        $this->patch(route('my.appointments.cancel', $completed))->assertSessionHas('error');

        $this->assertSame(AppointmentStatus::Pending, $past->fresh()->status);
        $this->assertSame(AppointmentStatus::Completed, $completed->fresh()->status);
    }

    public function test_a_donor_gets_403_on_staff_appointment_actions_and_other_donor_records(): void
    {
        $other = Appointment::factory()->create();

        $this->actingAs($this->user);
        $this->get(route('appointments.index'))->assertForbidden();
        $this->patch(route('appointments.confirm', $other))->assertForbidden();
        $this->patch(route('appointments.cancel', $other))->assertForbidden();
        $this->get(route('donors.show', $other->donor_id))->assertForbidden();
    }
}
