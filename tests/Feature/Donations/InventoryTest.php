<?php

namespace Tests\Feature\Donations;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Models\BloodUnit;
use App\Models\User;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryTest extends TestCase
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

    public function test_donors_get_403_on_every_inventory_page(): void
    {
        $unit = BloodUnit::factory()->create();

        $this->actingAs($this->userWithRole('donor'));
        $this->get(route('blood-units.index'))->assertForbidden();
        $this->get(route('blood-units.stock'))->assertForbidden();
        $this->get(route('blood-units.show', $unit))->assertForbidden();
        $this->patch(route('blood-units.discard', $unit), ['discard_reason' => 'x'])->assertForbidden();
        $this->patch(route('blood-units.storage', $unit), ['storage_location' => 'x'])->assertForbidden();
    }

    public function test_the_list_filters_by_type_component_status_expiry_and_number(): void
    {
        $oRed = BloodUnit::factory()->of(BloodComponent::RedCells, 'O+')->create(['unit_number' => 'BU-2026-000001']);
        $aPlasma = BloodUnit::factory()->of(BloodComponent::Plasma, 'A+')->create(['unit_number' => 'BU-2026-000002']);
        $soon = BloodUnit::factory()->of(BloodComponent::Platelets, 'A+')->expiresInDays(2)->create(['unit_number' => 'BU-2026-000003']);
        $issued = BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->create(['unit_number' => 'BU-2026-000004', 'status' => BloodUnitStatus::Issued]);

        $this->actingAs($this->technician);
        $ids = fn (array $query) => $this->get(route('blood-units.index', $query))->assertOk()->viewData('units')->pluck('id')->sort()->values()->all();

        $this->assertSame([$oRed->id], $ids(['blood_type' => $oRed->blood_type_id]));
        $this->assertSame([$aPlasma->id], $ids(['component' => 'plasma']));
        $this->assertSame([$issued->id], $ids(['status' => 'issued']));
        $this->assertSame([$soon->id], $ids(['expiring' => 7]));
        $this->assertSame([$aPlasma->id], $ids(['search' => '000002']));
    }

    public function test_the_unit_page_shows_the_donor_code_but_no_donor_personal_data(): void
    {
        $unit = BloodUnit::factory()->create();
        $donor = $unit->load('donation.donor.user')->donation->donor;

        $this->actingAs($this->technician)
            ->get(route('blood-units.show', $unit))
            ->assertOk()
            ->assertSee($donor->donor_code)
            ->assertDontSee($donor->user->name)
            ->assertDontSee($donor->national_id)
            ->assertSee(__('inventory.history.collected'));
    }

    public function test_staff_can_discard_a_unit_with_a_reason(): void
    {
        $unit = BloodUnit::factory()->create();

        $this->actingAs($this->technician)
            ->patch(route('blood-units.discard', $unit), ['discard_reason' => 'Bag damaged'])
            ->assertRedirect(route('blood-units.show', $unit));

        $unit->refresh();
        $this->assertSame(BloodUnitStatus::Discarded, $unit->status);
        $this->assertSame('Bag damaged', $unit->discard_reason);
        $this->assertNotNull($unit->discarded_at);
    }

    public function test_discarding_needs_a_reason_and_final_units_cannot_be_discarded(): void
    {
        $unit = BloodUnit::factory()->create();
        $issued = BloodUnit::factory()->create(['status' => BloodUnitStatus::Issued]);

        $this->actingAs($this->technician);
        $this->patch(route('blood-units.discard', $unit), ['discard_reason' => ''])->assertSessionHasErrors('discard_reason');
        $this->patch(route('blood-units.discard', $issued), ['discard_reason' => 'x'])->assertForbidden();

        $this->assertSame(BloodUnitStatus::Issued, $issued->fresh()->status);
    }

    public function test_staff_can_change_the_storage_location(): void
    {
        $unit = BloodUnit::factory()->create();

        $this->actingAs($this->technician)
            ->patch(route('blood-units.storage', $unit), ['storage_location' => 'Fridge Z-9'])
            ->assertRedirect(route('blood-units.show', $unit));

        $this->assertSame('Fridge Z-9', $unit->fresh()->storage_location);
    }

    public function test_the_stock_summary_counts_available_units_and_flags_low_stock(): void
    {
        BloodUnit::factory()->count(5)->of(BloodComponent::RedCells, 'O+')->create();
        BloodUnit::factory()->count(2)->of(BloodComponent::RedCells, 'A+')->create();
        BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->create(['status' => BloodUnitStatus::Issued]);
        BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->create(['expires_at' => now()->subDay()]);

        $summary = $this->actingAs($this->technician)
            ->get(route('blood-units.stock'))
            ->assertOk()
            ->assertSee(__('inventory.low_count', ['count' => 2]))
            ->viewData('summary')
            ->keyBy(fn (array $row) => $row['blood_type']->code);

        $this->assertSame(['count' => 5, 'low' => false], $summary['O+']['counts']['red_cells']);
        $this->assertSame(['count' => 2, 'low' => true], $summary['A+']['counts']['red_cells']);
        $this->assertSame(['count' => 0, 'low' => true], $summary['AB-']['counts']['plasma']);
    }

    public function test_the_expire_command_marks_only_past_available_and_reserved_units(): void
    {
        $pastAvailable = BloodUnit::factory()->create(['expires_at' => now()->subHour()]);
        $pastReserved = BloodUnit::factory()->create(['expires_at' => now()->subDay(), 'status' => BloodUnitStatus::Reserved]);
        $pastIssued = BloodUnit::factory()->create(['expires_at' => now()->subDay(), 'status' => BloodUnitStatus::Issued]);
        $fresh = BloodUnit::factory()->create(['expires_at' => now()->addDay()]);

        $this->artisan('bloodbank:expire-units')
            ->expectsOutput(__('inventory.expired_count', ['count' => 2]))
            ->assertSuccessful();

        $this->assertSame(BloodUnitStatus::Expired, $pastAvailable->fresh()->status);
        $this->assertSame(BloodUnitStatus::Expired, $pastReserved->fresh()->status);
        $this->assertSame(BloodUnitStatus::Issued, $pastIssued->fresh()->status);
        $this->assertSame(BloodUnitStatus::Available, $fresh->fresh()->status);
    }

    public function test_the_expire_command_is_scheduled_daily_at_00_10(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('10 0 * * *')->assertSuccessful();
    }
}
