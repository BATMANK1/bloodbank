<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\DonationType;
use App\Enums\Gender;
use App\Models\Appointment;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelScopesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BloodTypeSeeder::class);
    }

    public function test_available_and_expiring_within_scopes(): void
    {
        $soon = BloodUnit::factory()->expiresInDays(3)->create();
        $later = BloodUnit::factory()->expiresInDays(30)->create();
        BloodUnit::factory()->expiresInDays(3)->create(['status' => BloodUnitStatus::Issued]);
        BloodUnit::factory()->create(['expires_at' => now()->subHour()]);

        $this->assertEqualsCanonicalizing([$soon->id, $later->id], BloodUnit::available()->pluck('id')->all());
        $this->assertSame([$soon->id], BloodUnit::expiringWithin(7)->pluck('id')->all());
    }

    public function test_unit_factory_state_uses_the_component_shelf_life(): void
    {
        $unit = BloodUnit::factory()->of(BloodComponent::Platelets, 'A+')->create();

        $this->assertSame(5, (int) $unit->collected_at->diffInDays($unit->expires_at));
        $this->assertSame('A+', $unit->bloodType->code);
    }

    public function test_eligible_on_checks_age_weight_and_deferral(): void
    {
        $eligible = Donor::factory()->create(['date_of_birth' => now()->subYears(30)]);
        Donor::factory()->create(['date_of_birth' => now()->subYears(17)]);
        Donor::factory()->create(['date_of_birth' => now()->subYears(66)]);
        Donor::factory()->create(['weight_kg' => 49.5]);
        Donor::factory()->deferred(10)->create();
        $deferralOver = Donor::factory()->create(['deferred_until' => now()->subDay()]);

        $this->assertEqualsCanonicalizing(
            [$eligible->id, $deferralOver->id],
            Donor::eligibleOn(now())->pluck('id')->all(),
        );
    }

    public function test_eligible_on_checks_the_interval_by_donation_type(): void
    {
        $wholeBlood89 = Donor::factory()->create();
        Donation::factory()->for($wholeBlood89)->daysAgo(89)->create();

        $wholeBlood90 = Donor::factory()->create();
        Donation::factory()->for($wholeBlood90)->daysAgo(90)->create();

        $platelets8 = Donor::factory()->create();
        Donation::factory()->for($platelets8)->ofType(DonationType::Platelets)->daysAgo(8)->create();

        $rejectedRecent = Donor::factory()->create();
        Donation::factory()->for($rejectedRecent)->rejected()->daysAgo(5)->create();

        $eligible = Donor::eligibleOn(now())->pluck('id')->all();

        $this->assertNotContains($wholeBlood89->id, $eligible);
        $this->assertContains($wholeBlood90->id, $eligible);
        $this->assertContains($platelets8->id, $eligible);
        $this->assertContains($rejectedRecent->id, $eligible);
        $this->assertEqualsCanonicalizing([$wholeBlood89->id], Donor::notEligibleOn(now())->pluck('id')->all());
    }

    public function test_last_donation_ignores_rejected_donations(): void
    {
        $donor = Donor::factory()->create(['gender' => Gender::Female]);
        $counted = Donation::factory()->for($donor)->approved()->daysAgo(40)->create();
        Donation::factory()->for($donor)->rejected()->daysAgo(5)->create();

        $this->assertSame($counted->id, Donor::with('lastDonation')->find($donor->id)->lastDonation->id);
    }

    public function test_open_appointments_scope(): void
    {
        $pending = Appointment::factory()->create();
        $confirmed = Appointment::factory()->confirmed()->create();
        Appointment::factory()->cancelled()->create();
        Appointment::factory()->completed()->create(['status' => AppointmentStatus::Completed]);

        $this->assertEqualsCanonicalizing([$pending->id, $confirmed->id], Appointment::open()->pluck('id')->all());
    }

    public function test_code_generators(): void
    {
        $this->assertSame('DN-00001', Donor::nextDonorCode());
        Donor::factory()->create(['donor_code' => 'DN-00041']);
        $this->assertSame('DN-00042', Donor::nextDonorCode());

        $this->assertSame('BU-2026-000001', BloodUnit::nextUnitNumber(2026));
        BloodUnit::factory()->create(['unit_number' => 'BU-2026-000099']);
        $this->assertSame('BU-2026-000100', BloodUnit::nextUnitNumber(2026));
        $this->assertSame('BU-2027-000001', BloodUnit::nextUnitNumber(2027));

        BloodRequest::factory()->create(['request_code' => 'RQ-2026-00007']);
        $this->assertSame('RQ-2026-00008', BloodRequest::nextRequestCode(2026));
    }

    public function test_enum_labels_are_translated(): void
    {
        $this->assertSame('Partially fulfilled', BloodRequestStatus::PartiallyFulfilled->label());
        $this->assertSame('No-show', AppointmentStatus::NoShow->label());
        $this->assertSame(['male' => 'Male', 'female' => 'Female'], Gender::options());
    }
}
