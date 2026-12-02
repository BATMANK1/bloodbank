<?php

namespace Tests\Feature\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\BloodDriveStatus;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodDriveManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->admin = $this->userWithRole('admin');
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'title' => 'Campus blood drive',
            'location' => 'Main hall',
            'city' => 'Yanbu',
            'starts_at' => now()->addDays(5)->setTime(9, 0)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(5)->setTime(15, 0)->format('Y-m-d\TH:i'),
            'capacity' => 25,
            'description' => 'Bring your ID.',
            'status' => 'planned',
            ...$overrides,
        ];
    }

    public function test_every_role_with_drives_view_sees_the_list_and_details(): void
    {
        $drive = BloodDrive::factory()->create(['title' => 'Visible drive']);

        foreach (['admin', 'technician', 'donor'] as $role) {
            $this->actingAs($this->userWithRole($role));

            $this->get(route('blood-drives.index'))->assertOk()->assertSee('Visible drive');
            $this->get(route('blood-drives.show', $drive))->assertOk();
        }
    }

    public function test_technician_and_donor_cannot_manage_drives(): void
    {
        $drive = BloodDrive::factory()->create();

        foreach (['technician', 'donor'] as $role) {
            $this->actingAs($this->userWithRole($role));

            $this->get(route('blood-drives.create'))->assertForbidden();
            $this->post(route('blood-drives.store'), $this->validData())->assertForbidden();
            $this->get(route('blood-drives.edit', $drive))->assertForbidden();
            $this->put(route('blood-drives.update', $drive), $this->validData())->assertForbidden();
            $this->patch(route('blood-drives.cancel', $drive))->assertForbidden();
        }
    }

    public function test_a_donor_does_not_see_who_booked_at_a_drive(): void
    {
        $drive = BloodDrive::factory()->create();
        $appointment = Appointment::factory()->create(['blood_drive_id' => $drive->id]);
        $appointment->load('donor.user');

        $this->actingAs($this->userWithRole('donor'))
            ->get(route('blood-drives.show', $drive))
            ->assertOk()
            ->assertDontSee($appointment->donor->user->name);

        $this->actingAs($this->userWithRole('technician'))
            ->get(route('blood-drives.show', $drive))
            ->assertSee($appointment->donor->user->name);
    }

    public function test_list_shows_booked_places_against_capacity_and_filters(): void
    {
        $drive = BloodDrive::factory()->create(['title' => 'Small drive', 'capacity' => 2, 'city' => 'Taif']);
        Appointment::factory()->count(2)->create(['blood_drive_id' => $drive->id]);
        Appointment::factory()->cancelled()->create(['blood_drive_id' => $drive->id]);
        BloodDrive::factory()->cancelled()->create(['title' => 'Other drive', 'city' => 'Abha']);

        $this->actingAs($this->admin)
            ->get(route('blood-drives.index'))
            ->assertSee(__('drives.booked_of', ['booked' => 2, 'capacity' => 2]))
            ->assertSee(__('drives.full'));

        $this->get(route('blood-drives.index', ['city' => 'Taif']))->assertSee('Small drive')->assertDontSee('Other drive');
        $this->get(route('blood-drives.index', ['status' => 'cancelled']))->assertSee('Other drive')->assertDontSee('Small drive');
        $this->get(route('blood-drives.index', ['search' => 'Small']))->assertSee('Small drive')->assertDontSee('Other drive');
    }

    public function test_list_marks_only_drives_in_progress_as_active_now(): void
    {
        BloodDrive::factory()->active()->create(['title' => 'Running drive']);
        BloodDrive::factory()->create(['title' => 'Future drive']);
        BloodDrive::factory()->completed()->create(['title' => 'Past drive']);

        $response = $this->actingAs($this->admin)->get(route('blood-drives.index'))->assertOk();

        $this->assertSame(1, substr_count($response->getContent(), __('drives.active_now')));
        $this->get(route('blood-drives.index', ['search' => 'Future']))->assertDontSee(__('drives.active_now'));
        $this->get(route('blood-drives.index', ['search' => 'Running']))->assertSee(__('drives.active_now'));
    }

    public function test_admin_plans_a_drive(): void
    {
        $this->actingAs($this->admin)->get(route('blood-drives.create'))->assertOk();

        $this->post(route('blood-drives.store'), $this->validData())->assertSessionHasNoErrors();

        $drive = BloodDrive::where('title', 'Campus blood drive')->firstOrFail();
        $this->assertSame(BloodDriveStatus::Planned, $drive->status);
        $this->assertTrue($drive->creator->is($this->admin));
    }

    public function test_store_validation(): void
    {
        $this->actingAs($this->admin)
            ->post(route('blood-drives.store'), $this->validData([
                'title' => '',
                'city' => 'Nowhere',
                'starts_at' => now()->subDay()->format('Y-m-d\TH:i'),
                'ends_at' => now()->subDays(2)->format('Y-m-d\TH:i'),
                'capacity' => 0,
                'status' => 'cancelled',
            ]))
            ->assertSessionHasErrors(['title', 'city', 'starts_at', 'ends_at', 'capacity', 'status']);
    }

    public function test_capacity_cannot_drop_below_booked_places(): void
    {
        $drive = BloodDrive::factory()->create(['capacity' => 10]);
        Appointment::factory()->count(3)->create(['blood_drive_id' => $drive->id]);

        $this->actingAs($this->admin)
            ->put(route('blood-drives.update', $drive), $this->validData(['capacity' => 2]))
            ->assertSessionHasErrors(['capacity']);

        $this->put(route('blood-drives.update', $drive), $this->validData(['capacity' => 3, 'title' => 'Updated']))
            ->assertSessionHasNoErrors();

        $this->assertSame('Updated', $drive->refresh()->title);
    }

    public function test_cancelling_a_drive_cancels_its_open_appointments(): void
    {
        $drive = BloodDrive::factory()->active()->create();
        $pending = Appointment::factory()->create(['blood_drive_id' => $drive->id]);
        $confirmed = Appointment::factory()->confirmed()->create(['blood_drive_id' => $drive->id]);
        $elsewhere = Appointment::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('blood-drives.cancel', $drive))
            ->assertRedirect(route('blood-drives.show', $drive))
            ->assertSessionHas('success');

        $this->assertSame(BloodDriveStatus::Cancelled, $drive->refresh()->status);
        $this->assertSame(AppointmentStatus::Cancelled, $pending->refresh()->status);
        $this->assertSame(AppointmentStatus::Cancelled, $confirmed->refresh()->status);
        $this->assertSame(AppointmentStatus::Pending, $elsewhere->refresh()->status);

        $this->patch(route('blood-drives.cancel', $drive))->assertForbidden();
        $this->get(route('blood-drives.edit', $drive))->assertForbidden();
    }
}
