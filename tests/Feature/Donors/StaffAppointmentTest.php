<?php

namespace Tests\Feature\Donors;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffAppointmentTest extends TestCase
{
    use RefreshDatabase;

    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->technician = $this->userWithRole('technician');
    }

    public function test_the_list_filters_by_period_date_and_status(): void
    {
        $today = Appointment::factory()->create(['scheduled_at' => now()->setTime(23, 0)]);
        $upcoming = Appointment::factory()->confirmed()->create(['scheduled_at' => now()->addDays(3)]);
        $past = Appointment::factory()->completed()->create(['scheduled_at' => now()->subDays(3)]);

        $this->actingAs($this->technician);
        $ids = fn (array $query) => $this->get(route('appointments.index', $query))->assertOk()->viewData('appointments')->pluck('id')->sort()->values()->all();

        $this->assertSame([$today->id], $ids(['period' => 'today']));
        $this->assertSame([$today->id, $upcoming->id], $ids([]));
        $this->assertSame([$past->id], $ids(['period' => 'past']));
        $this->assertSame([$upcoming->id], $ids(['period' => 'all', 'status' => 'confirmed']));
        $this->assertSame([$upcoming->id], $ids(['date' => now()->addDays(3)->toDateString()]));
    }

    public function test_staff_can_confirm_a_pending_appointment(): void
    {
        $appointment = Appointment::factory()->create();

        $this->actingAs($this->technician)
            ->patch(route('appointments.confirm', $appointment))
            ->assertSessionHas('success');

        $appointment->refresh();
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->status);
        $this->assertSame($this->technician->id, $appointment->handled_by);
    }

    public function test_a_confirmed_appointment_cannot_be_confirmed_again(): void
    {
        $appointment = Appointment::factory()->confirmed()->create();

        $this->actingAs($this->technician)
            ->patch(route('appointments.confirm', $appointment))
            ->assertSessionHas('error', __('appointments.errors.cannot_confirm'));
    }

    public function test_staff_can_cancel_an_open_appointment_but_not_a_completed_one(): void
    {
        $open = Appointment::factory()->confirmed()->create();
        $completed = Appointment::factory()->completed()->create();

        $this->actingAs($this->technician);
        $this->patch(route('appointments.cancel', $open))->assertSessionHas('success');
        $this->patch(route('appointments.cancel', $completed))->assertSessionHas('error');

        $this->assertSame(AppointmentStatus::Cancelled, $open->fresh()->status);
        $this->assertSame(AppointmentStatus::Completed, $completed->fresh()->status);
    }

    public function test_no_show_is_only_possible_after_the_appointment_time(): void
    {
        $future = Appointment::factory()->confirmed()->create();
        $missed = Appointment::factory()->confirmed()->create(['scheduled_at' => now()->subHours(2)]);

        $this->actingAs($this->technician);
        $this->patch(route('appointments.no-show', $future))->assertSessionHas('error', __('appointments.errors.no_show_future'));
        $this->patch(route('appointments.no-show', $missed))->assertSessionHas('success');

        $this->assertSame(AppointmentStatus::Confirmed, $future->fresh()->status);
        $this->assertSame(AppointmentStatus::NoShow, $missed->fresh()->status);
    }

    public function test_confirmed_appointments_have_a_record_donation_button(): void
    {
        $confirmed = Appointment::factory()->confirmed()->create(['scheduled_at' => now()->addDay()]);

        $this->actingAs($this->technician)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee(route('donations.create', ['appointment' => $confirmed->id]), false);

        $this->get(route('donations.create', ['appointment' => $confirmed->id]))
            ->assertOk()
            ->assertSee($confirmed->donor->donor_code);
    }

    public function test_donors_cannot_open_the_record_donation_page(): void
    {
        $this->actingAs($this->userWithRole('donor'))
            ->get(route('donations.create'))
            ->assertForbidden();
    }
}
