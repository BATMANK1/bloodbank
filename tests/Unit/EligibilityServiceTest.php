<?php

namespace Tests\Unit;

use App\Enums\DonationType;
use App\Enums\Gender;
use App\Models\Donation;
use App\Models\Donor;
use App\Services\EligibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Every eligibility rule of SPEC §5, on a fixed "today" of 2026-06-15.
 */
class EligibilityServiceTest extends TestCase
{
    use RefreshDatabase;

    private EligibilityService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-06-15 10:00'));
        $this->service = new EligibilityService;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function donor(array $attributes = []): Donor
    {
        return Donor::factory()->create([
            'date_of_birth' => '1990-01-01',
            'weight_kg' => 70,
            'gender' => Gender::Male,
            ...$attributes,
        ]);
    }

    public function test_a_healthy_donor_without_donations_is_eligible_today(): void
    {
        $result = $this->service->check($this->donor());

        $this->assertTrue($result->eligible);
        $this->assertSame([], $result->reasons);
        $this->assertSame('2026-06-15', $result->nextEligibleDate->toDateString());
    }

    public function test_a_donor_under_18_is_not_eligible_until_their_18th_birthday(): void
    {
        $result = $this->service->check($this->donor(['date_of_birth' => '2008-09-20']));

        $this->assertFalse($result->eligible);
        $this->assertStringContainsString('at least 18 years old', $result->reasons[0]);
        $this->assertSame('2026-09-20', $result->nextEligibleDate->toDateString());
    }

    public function test_a_donor_turning_18_today_is_eligible(): void
    {
        $this->assertTrue($this->service->check($this->donor(['date_of_birth' => '2008-06-15']))->eligible);
    }

    public function test_a_donor_aged_65_is_eligible_but_66_is_not_and_gets_no_next_date(): void
    {
        $this->assertTrue($this->service->check($this->donor(['date_of_birth' => '1960-06-16']))->eligible);

        $result = $this->service->check($this->donor(['date_of_birth' => '1960-06-15']));

        $this->assertFalse($result->eligible);
        $this->assertStringContainsString('65 years old or younger', $result->reasons[0]);
        $this->assertNull($result->nextEligibleDate);
    }

    public function test_a_donor_under_50_kg_is_not_eligible_and_gets_no_next_date(): void
    {
        $this->assertTrue($this->service->check($this->donor(['weight_kg' => 50]))->eligible);

        $result = $this->service->check($this->donor(['weight_kg' => 49.5]));

        $this->assertFalse($result->eligible);
        $this->assertStringContainsString('at least 50 kg', $result->reasons[0]);
        $this->assertNull($result->nextEligibleDate);
    }

    public function test_a_deferred_donor_is_eligible_the_day_after_the_deferral_ends(): void
    {
        $donor = $this->donor(['deferred_until' => '2026-07-01', 'deferral_reason' => 'Low hemoglobin']);

        $result = $this->service->check($donor);
        $this->assertFalse($result->eligible);
        $this->assertStringContainsString('Deferred until 2026-07-01', $result->reasons[0]);
        $this->assertSame('2026-07-02', $result->nextEligibleDate->toDateString());

        $this->assertFalse($this->service->check($donor, CarbonImmutable::parse('2026-07-01'))->eligible);
        $this->assertTrue($this->service->check($donor, CarbonImmutable::parse('2026-07-02'))->eligible);
    }

    public function test_a_deferral_in_the_past_does_not_count(): void
    {
        $this->assertTrue($this->service->check($this->donor(['deferred_until' => '2026-06-14']))->eligible);
    }

    /**
     * @return array<string, array{DonationType, int}>
     */
    public static function intervals(): array
    {
        return [
            'whole blood: 90 days' => [DonationType::WholeBlood, 90],
            'plasma: 28 days' => [DonationType::Plasma, 28],
            'platelets: 7 days' => [DonationType::Platelets, 7],
        ];
    }

    #[DataProvider('intervals')]
    public function test_the_interval_depends_on_the_type_of_the_last_donation(DonationType $type, int $days): void
    {
        $donor = $this->donor();
        Donation::factory()->for($donor)->ofType($type)->create(['donated_at' => '2026-06-10 09:00']);

        $result = $this->service->check($donor);

        $this->assertFalse($result->eligible);
        $this->assertStringContainsString("$days days must pass", $result->reasons[0]);
        $this->assertSame(CarbonImmutable::parse('2026-06-10')->addDays($days)->toDateString(), $result->nextEligibleDate->toDateString());

        $dayBefore = CarbonImmutable::parse('2026-06-10')->addDays($days - 1);
        $this->assertFalse($this->service->check($donor, $dayBefore)->eligible);
        $this->assertTrue($this->service->check($donor, $dayBefore->addDay())->eligible);
    }

    public function test_approved_donations_count_but_rejected_ones_do_not(): void
    {
        $donor = $this->donor();
        Donation::factory()->for($donor)->rejected()->create(['donated_at' => '2026-06-01 09:00']);
        $this->assertTrue($this->service->check($donor)->eligible);

        Donation::factory()->for($donor)->approved()->create(['donated_at' => '2026-05-01 09:00']);
        $this->assertFalse($this->service->check($donor)->eligible);
    }

    public function test_a_short_interval_after_a_long_one_still_waits_for_the_long_one(): void
    {
        $donor = $this->donor();
        Donation::factory()->for($donor)->ofType(DonationType::WholeBlood)->create(['donated_at' => '2026-05-01 09:00']);
        Donation::factory()->for($donor)->ofType(DonationType::Platelets)->create(['donated_at' => '2026-06-12 09:00']);

        $result = $this->service->check($donor);

        $this->assertSame('2026-07-30', $result->nextEligibleDate->toDateString());
    }

    public function test_the_next_date_is_the_latest_of_all_problems_and_every_reason_is_listed(): void
    {
        $donor = $this->donor(['deferred_until' => '2026-06-20']);
        Donation::factory()->for($donor)->ofType(DonationType::Plasma)->create(['donated_at' => '2026-06-01 09:00']);

        $result = $this->service->check($donor);

        $this->assertCount(2, $result->reasons);
        $this->assertSame('2026-06-29', $result->nextEligibleDate->toDateString());
    }

    public function test_a_permanent_problem_means_no_next_date_even_with_temporary_ones(): void
    {
        $result = $this->service->check($this->donor(['weight_kg' => 45, 'deferred_until' => '2026-06-20']));

        $this->assertCount(2, $result->reasons);
        $this->assertNull($result->nextEligibleDate);
    }

    public function test_the_hemoglobin_minimum_depends_on_gender(): void
    {
        $male = $this->donor(['gender' => Gender::Male]);
        $female = $this->donor(['gender' => Gender::Female]);

        $this->assertNull($this->service->hemoglobinProblem($male, 13.0));
        $this->assertNotNull($this->service->hemoglobinProblem($male, 12.9));
        $this->assertNull($this->service->hemoglobinProblem($female, 12.5));
        $this->assertNotNull($this->service->hemoglobinProblem($female, 12.4));
    }

    public function test_the_sql_scope_agrees_with_the_service(): void
    {
        $donors = collect([
            $this->donor(),
            $this->donor(['date_of_birth' => '2010-01-01']),
            $this->donor(['date_of_birth' => '1950-01-01']),
            $this->donor(['weight_kg' => 45]),
            $this->donor(['deferred_until' => '2026-06-15']),
            $this->donor(['deferred_until' => '2026-06-14']),
        ]);
        $recent = $this->donor();
        Donation::factory()->for($recent)->ofType(DonationType::Platelets)->create(['donated_at' => '2026-06-10 09:00']);
        $older = $this->donor();
        Donation::factory()->for($older)->ofType(DonationType::Platelets)->create(['donated_at' => '2026-06-07 09:00']);
        $donors->push($recent, $older);

        $fromService = $donors->filter(fn (Donor $donor) => $this->service->check($donor)->eligible)->pluck('id')->sort()->values();
        $fromScope = Donor::eligibleOn(now())->pluck('id')->sort()->values();

        $this->assertSame($fromService->all(), $fromScope->all());
        $this->assertCount(3, $fromScope);
    }

    public function test_the_result_can_be_turned_into_an_array_for_the_api(): void
    {
        $this->assertSame(
            ['eligible' => true, 'reasons' => [], 'next_eligible_date' => '2026-06-15'],
            $this->service->check($this->donor())->toArray(),
        );
    }
}
