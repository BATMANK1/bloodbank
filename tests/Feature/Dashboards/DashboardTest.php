<?php

namespace Tests\Feature\Dashboards;

use App\Enums\BloodComponent;
use App\Enums\DonationType;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_the_admin_dashboard_shows_cards_four_charts_and_tables(): void
    {
        Donor::factory()->count(3)->create();
        BloodUnit::factory()->count(2)->of(BloodComponent::RedCells, 'O+')->create();
        BloodUnit::factory()->of(BloodComponent::Plasma, 'A+')->expiresInDays(3)->create();
        $request = BloodRequest::factory()->create();

        $response = $this->actingAs($this->userWithRole('admin'))->get('/dashboard')->assertOk();
        $data = $response->viewData('data');

        $cards = collect($data['cards'])->pluck('value', 'label');
        $this->assertSame(Donor::count(), $cards[__('dashboard.cards.total_donors')]);
        $this->assertSame(3, $cards[__('dashboard.cards.available_units')]);
        $this->assertSame(1, $cards[__('dashboard.cards.pending_requests')]);
        $this->assertSame(1, $cards[__('dashboard.cards.expiring_soon')]);

        $this->assertSame(['stock', 'donations_per_month', 'requests_by_status', 'donors_by_type'], array_keys($data['charts']));
        $this->assertCount(12, $data['charts']['donations_per_month']['labels']);
        $this->assertSame($request->request_code, $data['latest_requests'][0]['request_code']);

        $response->assertSee(__('dashboard.charts.stock_title'))
            ->assertSee(__('dashboard.view_as_table'))
            ->assertSee('role="img"', false)
            ->assertSee(__('dashboard.latest_requests'))
            ->assertSee(__('dashboard.low_stock_title'));
    }

    public function test_the_stock_chart_is_stacked_by_component(): void
    {
        BloodUnit::factory()->count(2)->of(BloodComponent::RedCells, 'O+')->create();
        BloodUnit::factory()->of(BloodComponent::Plasma, 'O+')->create();

        $chart = $this->actingAs($this->userWithRole('admin'))->get('/dashboard')->viewData('data')['charts']['stock'];

        $this->assertTrue($chart['stacked']);
        $this->assertCount(4, $chart['datasets']);
        $oPositive = array_search('O+', $chart['labels'], true);
        $byComponent = collect($chart['datasets'])->mapWithKeys(fn (array $dataset) => [$dataset['label'] => $dataset['data'][$oPositive]]);
        $this->assertSame(2, $byComponent[BloodComponent::RedCells->label()]);
        $this->assertSame(1, $byComponent[BloodComponent::Plasma->label()]);
    }

    public function test_the_technician_dashboard_shows_the_days_work(): void
    {
        $today = Appointment::factory()->confirmed()->create(['scheduled_at' => now()->setTime(23, 30)]);
        Appointment::factory()->create(['scheduled_at' => now()->addDays(2)]);
        Donation::factory()->create();
        $emergency = BloodRequest::factory()->emergency()->create();
        BloodRequest::factory()->create();

        $response = $this->actingAs($this->userWithRole('technician'))->get('/dashboard')->assertOk();
        $data = $response->viewData('data');

        $this->assertSame([$today->id], array_column($data['today_appointments'], 'id'));
        $this->assertSame([$emergency->id], array_column($data['requests_to_fulfil'], 'id'));
        $this->assertSame(['stock'], array_keys($data['charts']));
        $cards = collect($data['cards'])->pluck('value', 'label');
        $this->assertSame(1, $cards[__('dashboard.cards.awaiting_screening')]);

        $response->assertSee(__('dashboard.today_appointments'))
            ->assertSee(route('donations.create', ['appointment' => $today->id]), false)
            ->assertDontSee(__('dashboard.charts.donors_by_type_title'));
    }

    public function test_the_donor_dashboard_contains_only_their_own_data(): void
    {
        $user = $this->userWithRole('donor');
        $donor = Donor::factory()->for($user)->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        Donation::factory()->for($donor)->approved()->create(['donated_at' => now()->subYear()]);
        Donation::factory()->for($donor)->ofType(DonationType::Plasma)->daysAgo(10)->create();
        $next = Appointment::factory()->for($donor)->confirmed()->create(['scheduled_at' => now()->addDays(40)]);

        $other = Donor::factory()->create();
        Donation::factory()->count(3)->for($other)->approved()->create(['donated_at' => now()->subMonth()]);
        Appointment::factory()->for($other)->create(['scheduled_at' => now()->addDay()]);
        $drive = BloodDrive::factory()->active()->create();

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $data = $response->viewData('data');

        $this->assertSame(2, $data['total_donations']);
        $this->assertFalse($data['eligibility']['eligible']);
        $this->assertSame($next->scheduled_at->format('Y-m-d H:i'), $data['next_appointment']['scheduled_at']);
        $this->assertSame(2, array_sum($data['charts']['donations_per_year']['datasets'][0]['data']));
        $this->assertSame($drive->id, $data['upcoming_drives'][0]['id']);

        $response->assertSee(__('eligibility.not_eligible'))
            ->assertDontSee($other->donor_code)
            ->assertDontSee(__('dashboard.latest_requests'))
            ->assertDontSee(__('dashboard.charts.stock_title'));
    }

    public function test_the_donor_total_donations_card_has_a_heading(): void
    {
        $user = $this->userWithRole('donor');
        $donor = Donor::factory()->for($user)->create();
        Donation::factory()->for($donor)->approved()->create(['donated_at' => now()->subYear()]);

        $this->actingAs($user)->get('/dashboard')
            ->assertOk()
            ->assertSeeInOrder(['id="total-title"', __('dashboard.total_donations'), '1', __('dashboard.see_my_donations')], false);
    }

    public function test_donors_see_running_and_future_drives_but_not_ended_ones(): void
    {
        $user = $this->userWithRole('donor');
        Donor::factory()->for($user)->create();

        $ended = BloodDrive::factory()->active()->create([
            'title' => 'Ended drive', 'starts_at' => now()->subDays(2)->setTime(9, 0), 'ends_at' => now()->subMinute(),
        ]);
        $running = BloodDrive::factory()->active()->create([
            'title' => 'Running drive', 'starts_at' => now()->subDay()->setTime(9, 0), 'ends_at' => now()->addDays(5)->setTime(16, 0),
        ]);
        $future = BloodDrive::factory()->create([
            'title' => 'Future drive', 'starts_at' => now()->addDays(3)->setTime(9, 0), 'ends_at' => now()->addDays(3)->setTime(16, 0),
        ]);

        $response = $this->actingAs($user)->get('/dashboard')->assertOk();
        $drives = collect($response->viewData('data')['upcoming_drives'])->keyBy('id');

        $this->assertFalse($drives->has($ended->id));
        $this->assertTrue($drives[$running->id]['in_progress']);
        $this->assertFalse($drives[$future->id]['in_progress']);

        $response->assertDontSee('Ended drive')
            ->assertSeeInOrder(['Running drive', __('drives.active_now'), $running->ends_at->format('Y-m-d H:i'), 'Future drive'])
            ->assertSee(__('drives.active_now'));
        $this->assertSame(1, substr_count($response->getContent(), __('drives.active_now')));
    }

    public function test_charts_have_a_summary_label_and_a_table_with_the_same_numbers(): void
    {
        BloodUnit::factory()->count(4)->of(BloodComponent::RedCells, 'B-')->create();

        $this->actingAs($this->userWithRole('technician'))
            ->get('/dashboard')
            ->assertSee(__('dashboard.charts.stock_summary', ['total' => 4]))
            ->assertSee('aria-controls="chart-stock-table"', false)
            ->assertSeeInOrder(['<th scope="row" class="fw-normal"><bdi>B-</bdi></th>', '<td class="text-end">4</td>'], false);
    }
}
