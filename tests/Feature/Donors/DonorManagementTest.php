<?php

namespace Tests\Feature\Donors;

use App\Enums\DonationType;
use App\Models\Appointment;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $technician;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->technician = $this->userWithRole('technician');
    }

    /**
     * @return array<string, string>
     */
    private function walkInInput(array $overrides = []): array
    {
        return [
            'name' => 'Walk In Donor',
            'email' => 'walkin@example.com',
            'phone' => '0559876543',
            'national_id' => '1555555555',
            'gender' => 'male',
            'date_of_birth' => '1985-02-20',
            'weight_kg' => '80',
            'city' => 'Riyadh',
            ...$overrides,
        ];
    }

    public function test_donors_cannot_open_staff_donor_pages(): void
    {
        $donorUser = $this->userWithRole('donor');
        $donor = Donor::factory()->create();

        $this->actingAs($donorUser);
        $this->get(route('donors.index'))->assertForbidden();
        $this->get(route('donors.create'))->assertForbidden();
        $this->post(route('donors.store'), $this->walkInInput())->assertForbidden();
        $this->get(route('donors.show', $donor))->assertForbidden();
        $this->get(route('donors.edit', $donor))->assertForbidden();
        $this->put(route('donors.update', $donor), $this->walkInInput())->assertForbidden();
        $this->post(route('donors.defer', $donor), ['deferred_until' => now()->addWeek()->toDateString(), 'deferral_reason' => 'x'])->assertForbidden();
        $this->delete(route('donors.clear-deferral', $donor))->assertForbidden();
        $this->delete(route('donors.destroy', $donor))->assertForbidden();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('donors.index'))->assertRedirect(route('login'));
    }

    public function test_the_list_searches_by_name_national_id_and_code(): void
    {
        $sara = Donor::factory()->for(User::factory()->state(['name' => 'Sara Findme']))->create(['national_id' => '1999999999', 'donor_code' => 'DN-07777']);
        Donor::factory()->count(2)->create();

        $this->actingAs($this->technician);

        foreach (['Findme', '1999999999', 'DN-07777'] as $term) {
            $donors = $this->get(route('donors.index', ['search' => $term]))->assertOk()->viewData('donors');
            $this->assertSame([$sara->id], $donors->pluck('id')->all(), "search: $term");
        }
    }

    public function test_the_list_filters_by_blood_type_city_and_eligibility(): void
    {
        $oPositive = Donor::factory()->withBloodType('O+')->create(['city' => 'Tabuk']);
        $aPositive = Donor::factory()->withBloodType('A+')->create(['city' => 'Abha']);
        $deferred = Donor::factory()->withBloodType('A+')->deferred()->create(['city' => 'Abha', 'date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        $unknown = Donor::factory()->create(['city' => 'Tabuk']);

        $this->actingAs($this->technician);

        $ids = fn (array $query) => $this->get(route('donors.index', $query))->assertOk()->viewData('donors')->pluck('id')->sort()->values()->all();

        $this->assertSame([$oPositive->id], $ids(['blood_type' => $oPositive->blood_type_id]));
        $this->assertSame([$unknown->id], $ids(['blood_type' => 'unknown']));
        $this->assertSame([$aPositive->id, $deferred->id], $ids(['city' => 'Abha']));
        $this->assertSame([$deferred->id], $ids(['eligible' => 'no']));
        $this->assertNotContains($deferred->id, $ids(['eligible' => 'yes']));
    }

    public function test_staff_can_register_a_walk_in_donor(): void
    {
        $this->actingAs($this->technician)
            ->post(route('donors.store'), $this->walkInInput())
            ->assertRedirect();

        $user = User::where('email', 'walkin@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('donor'));
        $this->assertDatabaseHas('donors', ['user_id' => $user->id, 'national_id' => '1555555555', 'city' => 'Riyadh']);
        $this->assertMatchesRegularExpression('/^DN-\d{5}$/', $user->donor()->value('donor_code'));
    }

    public function test_walk_in_registration_is_validated(): void
    {
        Donor::factory()->create(['national_id' => '1555555555']);

        $this->actingAs($this->technician)
            ->post(route('donors.store'), $this->walkInInput(['email' => 'bad', 'weight_kg' => '']))
            ->assertSessionHasErrors(['email', 'weight_kg', 'national_id']);

        $this->assertDatabaseMissing('users', ['name' => 'Walk In Donor']);
    }

    public function test_the_donor_page_shows_profile_eligibility_history_and_appointments(): void
    {
        $donor = Donor::factory()->withBloodType('B-')->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        Donation::factory()->for($donor)->ofType(DonationType::Plasma)->daysAgo(10)->create();
        Appointment::factory()->for($donor)->create();

        $this->actingAs($this->technician)
            ->get(route('donors.show', $donor))
            ->assertOk()
            ->assertSee($donor->donor_code)
            ->assertSee('B-')
            ->assertSee(__('eligibility.not_eligible'))
            ->assertSee(__('enums.donation_type.plasma'))
            ->assertSee(__('appointments.main_centre'));
    }

    public function test_staff_can_edit_a_donor(): void
    {
        $donor = Donor::factory()->create();

        $this->actingAs($this->technician)
            ->put(route('donors.update', $donor), $this->walkInInput(['name' => 'Renamed', 'weight_kg' => '91']))
            ->assertRedirect(route('donors.show', $donor));

        $this->assertSame('Renamed', $donor->user()->value('name'));
        $this->assertSame('91.00', $donor->fresh()->weight_kg);
    }

    public function test_editing_keeps_the_donors_own_national_id_and_email_valid(): void
    {
        $donor = Donor::factory()->create(['national_id' => '1444444444']);
        $email = $donor->user()->value('email');

        $this->actingAs($this->technician)
            ->put(route('donors.update', $donor), $this->walkInInput(['national_id' => '1444444444', 'email' => $email]))
            ->assertSessionHasNoErrors();
    }

    public function test_staff_can_set_and_clear_a_deferral(): void
    {
        $donor = Donor::factory()->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        $until = now()->addDays(20)->toDateString();

        $this->actingAs($this->technician)
            ->post(route('donors.defer', $donor), ['deferred_until' => $until, 'deferral_reason' => 'Recent tattoo'])
            ->assertRedirect(route('donors.show', $donor));

        $donor->refresh();
        $this->assertSame($until, $donor->deferred_until->toDateString());
        $this->assertSame('Recent tattoo', $donor->deferral_reason);
        $this->assertTrue($donor->isDeferred());

        $this->delete(route('donors.clear-deferral', $donor))->assertRedirect(route('donors.show', $donor));

        $donor->refresh();
        $this->assertNull($donor->deferred_until);
        $this->assertNull($donor->deferral_reason);
    }

    public function test_a_deferral_needs_a_reason_and_a_date_not_in_the_past(): void
    {
        $donor = Donor::factory()->create();

        $this->actingAs($this->technician)
            ->post(route('donors.defer', $donor), ['deferred_until' => now()->subDay()->toDateString(), 'deferral_reason' => ''])
            ->assertSessionHasErrors(['deferred_until', 'deferral_reason']);
    }

    public function test_only_admins_can_delete_donors(): void
    {
        $donor = Donor::factory()->create();

        $this->actingAs($this->technician)->delete(route('donors.destroy', $donor))->assertForbidden();
        $this->assertNotSoftDeleted($donor);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('donors.destroy', $donor))
            ->assertRedirect(route('donors.index'));

        $this->assertSoftDeleted($donor);
        $this->assertFalse($donor->user()->value('is_active'));
    }

    public function test_technicians_do_not_see_the_delete_button(): void
    {
        $donor = Donor::factory()->create();

        $this->actingAs($this->technician)
            ->get(route('donors.show', $donor))
            ->assertDontSee(__('donors.delete'));
    }
}
