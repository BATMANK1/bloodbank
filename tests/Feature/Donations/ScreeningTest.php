<?php

namespace Tests\Feature\Donations;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Enums\ScreeningResult;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScreeningTest extends TestCase
{
    use RefreshDatabase;

    private User $technician;

    private int $aNegative;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->technician = $this->userWithRole('technician');
        $this->aNegative = BloodType::where('code', 'A-')->value('id');
        $this->travelTo(now()->setTime(12, 0));
    }

    private function collected(DonationType $type = DonationType::WholeBlood): Donation
    {
        return Donation::factory()->ofType($type)->create(['donated_at' => now()->subHours(2)]);
    }

    public function test_the_waiting_list_shows_only_collected_unscreened_donations(): void
    {
        $waiting = $this->collected();
        Donation::factory()->approved()->create();

        $donations = $this->actingAs($this->technician)->get(route('screenings.index'))->assertOk()->viewData('donations');

        $this->assertSame([$waiting->id], $donations->pluck('id')->all());
    }

    public function test_a_passed_whole_blood_donation_kept_whole_makes_one_unit_expiring_in_35_days(): void
    {
        $donation = $this->collected();

        $this->actingAs($this->technician)
            ->post(route('screenings.store', $donation), ['blood_type_id' => $this->aNegative, 'separate' => '0'])
            ->assertRedirect(route('donations.show', $donation));

        $donation->refresh();
        $this->assertSame(DonationStatus::Approved, $donation->status);
        $this->assertSame(ScreeningResult::Passed, $donation->screening()->firstOrFail()->result);
        $this->assertSame($this->aNegative, $donation->donor()->value('blood_type_id'));

        $unit = $donation->bloodUnits()->sole();
        $this->assertSame(BloodComponent::WholeBlood, $unit->component);
        $this->assertSame(BloodUnitStatus::Available, $unit->status);
        $this->assertSame($this->aNegative, $unit->blood_type_id);
        $this->assertSame(450, $unit->volume_ml);
        $this->assertTrue($unit->expires_at->equalTo($donation->donated_at->copy()->addDays(35)));
        $this->assertMatchesRegularExpression('/^BU-'.now()->year.'-\d{6}$/', $unit->unit_number);
    }

    public function test_a_separated_whole_blood_donation_makes_three_units_with_their_own_shelf_life(): void
    {
        $donation = $this->collected();

        $this->actingAs($this->technician)
            ->post(route('screenings.store', $donation), ['blood_type_id' => $this->aNegative, 'separate' => '1']);

        $units = $donation->bloodUnits()->get()->keyBy(fn (BloodUnit $unit) => $unit->component->value);

        $this->assertEqualsCanonicalizing(['red_cells', 'plasma', 'platelets'], $units->keys()->all());
        foreach (['red_cells' => 42, 'plasma' => 365, 'platelets' => 5] as $component => $days) {
            $this->assertTrue($units[$component]->expires_at->equalTo($donation->donated_at->copy()->addDays($days)), $component);
        }
        $this->assertSame(280, $units['red_cells']->volume_ml);
    }

    public function test_plasma_and_platelet_donations_make_one_unit_of_their_component_even_if_separate_is_sent(): void
    {
        $plasma = $this->collected(DonationType::Plasma);
        $platelets = $this->collected(DonationType::Platelets);

        $this->actingAs($this->technician);
        $this->post(route('screenings.store', $plasma), ['blood_type_id' => $this->aNegative, 'separate' => '1']);
        $this->post(route('screenings.store', $platelets), ['blood_type_id' => $this->aNegative]);

        $this->assertSame(BloodComponent::Plasma, $plasma->bloodUnits()->sole()->component);
        $this->assertSame(600, $plasma->bloodUnits()->sole()->volume_ml);
        $this->assertSame(BloodComponent::Platelets, $platelets->bloodUnits()->sole()->component);
    }

    public function test_a_failed_screening_rejects_the_donation_creates_no_units_and_defers_the_donor(): void
    {
        $donation = $this->collected();

        $this->actingAs($this->technician)
            ->post(route('screenings.store', $donation), ['blood_type_id' => $this->aNegative, 'hcv' => '1', 'separate' => '1'])
            ->assertRedirect(route('donations.show', $donation));

        $donation->refresh();
        $this->assertSame(DonationStatus::Rejected, $donation->status);
        $this->assertSame(0, BloodUnit::count());
        $this->assertTrue((bool) $donation->screening()->value('hcv'));

        $donor = Donor::find($donation->donor_id);
        $this->assertSame(now()->addDays(365)->toDateString(), $donor->deferred_until->toDateString());
        $this->assertSame(__('screenings.deferral_reason'), $donor->deferral_reason);
        $this->assertNull($donor->blood_type_id);
    }

    public function test_a_donation_cannot_be_screened_twice(): void
    {
        $donation = $this->collected();

        $this->actingAs($this->technician);
        $this->post(route('screenings.store', $donation), ['blood_type_id' => $this->aNegative]);
        $this->post(route('screenings.store', $donation), ['blood_type_id' => $this->aNegative])->assertSessionHasErrors('donation');

        $this->assertSame(1, BloodUnit::count());
    }

    public function test_the_blood_type_is_required(): void
    {
        $donation = $this->collected();

        $this->actingAs($this->technician)
            ->post(route('screenings.store', $donation), [])
            ->assertSessionHasErrors('blood_type_id');
    }

    public function test_donors_get_403_on_screening(): void
    {
        $donation = $this->collected();

        $this->actingAs($this->userWithRole('donor'));
        $this->get(route('screenings.index'))->assertForbidden();
        $this->get(route('screenings.create', $donation))->assertForbidden();
        $this->post(route('screenings.store', $donation), ['blood_type_id' => $this->aNegative])->assertForbidden();
    }

    public function test_the_form_offers_separation_only_for_whole_blood(): void
    {
        $this->actingAs($this->technician);

        $this->get(route('screenings.create', $this->collected()))->assertOk()->assertSee(__('screenings.separate'));
        $this->get(route('screenings.create', $this->collected(DonationType::Plasma)))->assertOk()->assertDontSee(__('screenings.separate'));
    }
}
