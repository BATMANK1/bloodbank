<?php

namespace Tests\Feature\Dashboards;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\DonationType;
use App\Enums\RequestUrgency;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Report numbers checked against a small dataset built here, inside
 * 2026-06-01 .. 2026-06-30, with one record outside the range each time.
 */
class ReportTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $from;

    private CarbonImmutable $to;

    private ReportService $reports;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->travelTo(CarbonImmutable::parse('2026-07-05 12:00'));
        $this->from = CarbonImmutable::parse('2026-06-01');
        $this->to = CarbonImmutable::parse('2026-06-30');
        $this->reports = new ReportService;
    }

    private function bloodTypeId(string $code): int
    {
        return BloodType::where('code', $code)->value('id');
    }

    public function test_donations_by_blood_type_and_donation_type(): void
    {
        $oPositive = Donor::factory()->create(['blood_type_id' => $this->bloodTypeId('O+')]);
        $unknown = Donor::factory()->create();
        Donation::factory()->count(2)->for($oPositive)->create(['donated_at' => '2026-06-10 10:00']);
        Donation::factory()->for($oPositive)->ofType(DonationType::Plasma)->create(['donated_at' => '2026-06-30 18:00']);
        Donation::factory()->for($unknown)->ofType(DonationType::Platelets)->create(['donated_at' => '2026-06-01 08:00']);
        Donation::factory()->for($oPositive)->create(['donated_at' => '2026-05-31 23:00']);

        $table = $this->reports->donationsByBloodType($this->from, $this->to);
        $rows = collect($table['rows'])->keyBy('blood_type');

        $this->assertSame(['blood_type' => 'O+', 'whole_blood' => 2, 'plasma' => 1, 'platelets' => 0, 'total' => 3], $rows['O+']);
        $this->assertSame(1, $rows[__('donors.unknown')]['platelets']);
        $this->assertSame(0, $rows['AB-']['total']);
        $this->assertSame(4, $table['footer']['total']);
    }

    public function test_units_collected_issued_expired_discarded_and_wastage(): void
    {
        $make = fn (array $attributes) => BloodUnit::factory()->of(BloodComponent::RedCells, 'A+')->create([
            'collected_at' => '2026-06-05 10:00', 'expires_at' => '2026-07-17 10:00', ...$attributes,
        ]);
        $make([]);
        $make(['status' => BloodUnitStatus::Issued, 'issued_at' => '2026-06-20 09:00']);
        $make(['status' => BloodUnitStatus::Expired, 'expires_at' => '2026-06-25 10:00']);
        $make(['status' => BloodUnitStatus::Discarded, 'discarded_at' => '2026-06-07 10:00']);
        $make(['collected_at' => '2026-05-20 10:00']);

        $table = $this->reports->units($this->from, $this->to);
        $redCells = collect($table['rows'])->firstWhere('component', BloodComponent::RedCells->label());

        $this->assertSame(4, $redCells['collected']);
        $this->assertSame(1, $redCells['issued']);
        $this->assertSame(1, $redCells['expired']);
        $this->assertSame(1, $redCells['discarded']);
        $this->assertSame(50.0, $redCells['wastage']);
        $this->assertSame('—', collect($table['rows'])->firstWhere('component', BloodComponent::Plasma->label())['wastage']);
        $this->assertSame(50.0, $table['footer']['wastage']);
    }

    public function test_request_fulfilment_rate_and_average_hours(): void
    {
        $make = fn (array $attributes) => BloodRequest::factory()->create(['created_at' => '2026-06-10 08:00', ...$attributes]);
        $make(['status' => BloodRequestStatus::Fulfilled, 'fulfilled_at' => '2026-06-10 12:00']);
        $make(['status' => BloodRequestStatus::Fulfilled, 'fulfilled_at' => '2026-06-11 08:00']);
        $make(['status' => BloodRequestStatus::PartiallyFulfilled]);
        $make(['status' => BloodRequestStatus::Approved]);
        $make(['status' => BloodRequestStatus::Rejected]);
        $make(['status' => BloodRequestStatus::Fulfilled, 'urgency' => RequestUrgency::Emergency, 'fulfilled_at' => '2026-06-10 09:00']);
        $make(['status' => BloodRequestStatus::Fulfilled, 'created_at' => '2026-07-01 08:00', 'fulfilled_at' => '2026-07-01 09:00']);

        $table = $this->reports->requests($this->from, $this->to);
        $normal = collect($table['rows'])->firstWhere('urgency', RequestUrgency::Normal->label());

        $this->assertSame(5, $normal['total']);
        $this->assertSame(2, $normal['fulfilled']);
        $this->assertSame(1, $normal['partially']);
        $this->assertSame(1, $normal['rejected_cancelled']);
        $this->assertSame(50.0, $normal['rate']);
        $this->assertSame(14.0, $normal['avg_hours']);

        $this->assertSame(6, $table['footer']['total']);
        $this->assertSame(60.0, $table['footer']['rate']);
        $this->assertSame(9.7, $table['footer']['avg_hours']);
    }

    public function test_top_donors_counts_only_approved_donations_in_the_range(): void
    {
        $first = Donor::factory()->create(['donor_code' => 'DN-00001']);
        $second = Donor::factory()->create(['donor_code' => 'DN-00002']);
        Donor::factory()->create(['donor_code' => 'DN-00003']);
        Donation::factory()->count(2)->for($first)->approved()->create(['donated_at' => '2026-06-15 10:00']);
        Donation::factory()->for($second)->approved()->create(['donated_at' => '2026-06-15 10:00']);
        Donation::factory()->count(3)->for($second)->rejected()->create(['donated_at' => '2026-06-15 10:00']);
        Donation::factory()->count(5)->for($second)->approved()->create(['donated_at' => '2026-04-01 10:00']);

        $rows = $this->reports->topDonors($this->from, $this->to)['rows'];

        $this->assertSame(['DN-00001', 'DN-00002'], array_column($rows, 'donor_code'));
        $this->assertSame([2, 1], array_column($rows, 'donations'));
        $this->assertSame([900, 450], array_column($rows, 'volume'));
        $this->assertSame(1, $rows[0]['rank']);
    }

    public function test_the_reports_page_defaults_to_the_last_30_days(): void
    {
        $response = $this->actingAs($this->userWithRole('technician'))->get(route('reports.index'))->assertOk();

        $this->assertSame('2026-06-06', $response->viewData('from')->toDateString());
        $this->assertSame('2026-07-05', $response->viewData('to')->toDateString());
        $response->assertSee(__('reports.tables.units.title'))->assertDontSee(__('reports.export_csv'));
    }

    public function test_the_date_range_is_validated(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('reports.index', ['from' => '2026-06-30', 'to' => '2026-06-01']))
            ->assertSessionHasErrors('to');
    }

    public function test_admins_can_export_a_table_as_csv(): void
    {
        $donor = Donor::factory()->create(['blood_type_id' => $this->bloodTypeId('O+')]);
        Donation::factory()->for($donor)->create(['donated_at' => '2026-06-10 10:00']);

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('reports.export', ['table' => 'donations', 'from' => '2026-06-01', 'to' => '2026-06-30']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->assertDownload('donations_2026-06-01_2026-06-30.csv');

        $lines = explode("\n", trim(str_replace("\xEF\xBB\xBF", '', $response->streamedContent())));
        $this->assertSame('"Blood type","Whole blood",Plasma,Platelets,Total', $lines[0]);
        $this->assertContains('O+,1,0,0,1', $lines);
        $this->assertSame('Total,1,0,0,1', end($lines));
    }

    public function test_technicians_cannot_export_and_donors_cannot_see_reports(): void
    {
        $this->actingAs($this->userWithRole('technician'))
            ->get(route('reports.export', ['table' => 'units']))
            ->assertForbidden();

        $donor = $this->userWithRole('donor');
        $this->actingAs($donor)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($donor)->get(route('reports.export', ['table' => 'units']))->assertForbidden();
    }

    public function test_an_unknown_table_is_not_found(): void
    {
        $this->actingAs($this->userWithRole('admin'))->get(route('reports.export', ['table' => 'secrets']))->assertNotFound();
    }

    public function test_csv_values_with_commas_are_quoted(): void
    {
        $user = User::factory()->create(['name' => 'Comma, Name']);
        $donor = Donor::factory()->for($user)->create(['donor_code' => 'DN-00009']);
        Donation::factory()->for($donor)->approved()->create(['donated_at' => '2026-06-15 10:00']);

        $content = $this->actingAs($this->userWithRole('admin'))
            ->get(route('reports.export', ['table' => 'top_donors', 'from' => '2026-06-01', 'to' => '2026-06-30']))
            ->streamedContent();

        $this->assertStringContainsString('1,DN-00009,"Comma, Name"', $content);
    }
}
