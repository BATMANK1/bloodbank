<?php

namespace Tests\Feature\Requests;

use App\Enums\BloodComponent;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\DonationApproved;
use App\Notifications\EmergencyRequestCreated;
use App\Notifications\LowStockSummary;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class NotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $technician;

    private User $donorUser;

    private Donor $donor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->admin = $this->userWithRole('admin');
        $this->technician = $this->userWithRole('technician');
        $this->donorUser = $this->userWithRole('donor');
        $this->donor = Donor::factory()->for($this->donorUser)->create();
    }

    public function test_the_donor_is_told_when_staff_confirm_or_cancel_their_appointment(): void
    {
        Notification::fake();
        $first = Appointment::factory()->for($this->donor)->create();
        $second = Appointment::factory()->for($this->donor)->confirmed()->create();

        $this->actingAs($this->technician);
        $this->patch(route('appointments.confirm', $first));
        $this->patch(route('appointments.cancel', $second));

        Notification::assertSentTo($this->donorUser, AppointmentConfirmed::class, fn ($n) => $n->appointment->is($first));
        Notification::assertSentTo($this->donorUser, AppointmentCancelled::class, fn ($n) => $n->appointment->is($second));
        Notification::assertNotSentTo([$this->admin, $this->technician], AppointmentConfirmed::class);
    }

    public function test_the_donor_is_told_when_a_blood_drive_with_their_appointment_is_cancelled(): void
    {
        Notification::fake();
        $drive = BloodDrive::factory()->active()->create();
        Appointment::factory()->for($this->donor)->for($drive)->create();

        $this->actingAs($this->admin)->patch(route('blood-drives.cancel', $drive));

        Notification::assertSentTo($this->donorUser, AppointmentCancelled::class);
    }

    public function test_the_donor_is_thanked_when_screening_passes_but_not_when_it_fails(): void
    {
        Notification::fake();
        $passed = Donation::factory()->for($this->donor)->create();
        $failed = Donation::factory()->for($this->donor)->create();
        $type = BloodType::where('code', 'O+')->value('id');

        $this->actingAs($this->technician);
        $this->post(route('screenings.store', $passed), ['blood_type_id' => $type]);
        $this->post(route('screenings.store', $failed), ['blood_type_id' => $type, 'hiv' => '1']);

        Notification::assertSentToTimes($this->donorUser, DonationApproved::class, 1);
        Notification::assertSentTo($this->donorUser, DonationApproved::class, fn ($n) => $n->donation->is($passed));
    }

    public function test_an_emergency_request_notifies_everyone_who_can_fulfil_requests(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)->post(route('blood-requests.store'), [
            'hospital_id' => Hospital::factory()->create()->id,
            'blood_type_id' => BloodType::where('code', 'O-')->value('id'),
            'component' => 'red_cells',
            'units_requested' => 2,
            'urgency' => 'emergency',
            'needed_by' => now()->toDateString(),
        ]);

        Notification::assertSentTo([$this->technician, $this->admin], EmergencyRequestCreated::class);
        Notification::assertNotSentTo($this->donorUser, EmergencyRequestCreated::class);
    }

    public function test_a_normal_request_sends_no_notification(): void
    {
        Notification::fake();

        $this->actingAs($this->admin)->post(route('blood-requests.store'), [
            'hospital_id' => Hospital::factory()->create()->id,
            'blood_type_id' => BloodType::where('code', 'O-')->value('id'),
            'component' => 'red_cells',
            'units_requested' => 2,
            'urgency' => 'normal',
            'needed_by' => now()->addDay()->toDateString(),
        ]);

        Notification::assertNothingSent();
    }

    public function test_the_low_stock_command_notifies_admins_only(): void
    {
        Notification::fake();

        $this->artisan('bloodbank:low-stock-alert')->assertSuccessful();

        Notification::assertSentTo($this->admin, LowStockSummary::class, fn ($n) => $n->count === 32);
        Notification::assertNotSentTo([$this->technician, $this->donorUser], LowStockSummary::class);
    }

    public function test_the_low_stock_command_sends_nothing_when_stock_is_fine(): void
    {
        Notification::fake();
        foreach (BloodType::pluck('code') as $code) {
            foreach (BloodComponent::cases() as $component) {
                BloodUnit::factory()->count(5)->of($component, $code)->create();
            }
        }

        $this->artisan('bloodbank:low-stock-alert')->expectsOutput(__('notifications.low_stock_none'))->assertSuccessful();

        Notification::assertNothingSent();
    }

    public function test_the_low_stock_command_is_scheduled_daily_at_8(): void
    {
        $this->assertScheduled('bloodbank:low-stock-alert', '0 8 * * *');
    }

    public function test_the_bell_shows_the_unread_count_and_the_page_lists_translated_messages(): void
    {
        $appointment = Appointment::factory()->for($this->donor)->create();
        $this->donorUser->notify(new AppointmentConfirmed($appointment));
        $this->donorUser->notify(new AppointmentCancelled($appointment));

        $this->actingAs($this->donorUser)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee(trans_choice('notifications.unread_count', 2, ['count' => 2]))
            ->assertSee(__('notifications.appointment_confirmed', ['date' => $appointment->scheduled_at->format('Y-m-d H:i')]))
            ->assertSee(__('notifications.mark_all_read'));
    }

    public function test_mark_all_as_read_and_open_one(): void
    {
        $appointment = Appointment::factory()->for($this->donor)->create();
        $this->donorUser->notify(new AppointmentConfirmed($appointment));
        $this->donorUser->notify(new AppointmentConfirmed($appointment));

        $first = $this->donorUser->notifications()->first();

        $this->actingAs($this->donorUser)
            ->post(route('notifications.open', $first->id))
            ->assertRedirect(route('my.appointments.index'));
        $this->assertSame(1, $this->donorUser->unreadNotifications()->count());

        $this->post(route('notifications.read-all'))->assertRedirect(route('notifications.index'));
        $this->assertSame(0, $this->donorUser->unreadNotifications()->count());
    }

    public function test_a_user_cannot_open_someone_elses_notification(): void
    {
        $appointment = Appointment::factory()->for($this->donor)->create();
        $this->donorUser->notify(new AppointmentConfirmed($appointment));
        $id = $this->donorUser->notifications()->value('id');

        $this->actingAs($this->technician)->post(route('notifications.open', $id))->assertNotFound();
        $this->assertSame(1, $this->donorUser->unreadNotifications()->count());
    }
}
