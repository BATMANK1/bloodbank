<?php

namespace Tests\Feature;

use App\Enums\AppointmentStatus;
use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\DonationStatus;
use App\Enums\RequestUrgency;
use App\Enums\ScreeningResult;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Runs the full DatabaseSeeder once and checks SPEC §8.
 */
class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_minimum_demo_volume(): void
    {
        $this->assertSame(8, BloodType::count());
        $this->assertSame(63, DB::table('blood_type_compatibility')->count());
        $this->assertSame(4, User::role('technician')->count());
        $this->assertGreaterThanOrEqual(40, Donor::count());
        $this->assertSame(10, Hospital::count());
        $this->assertSame(8, BloodDrive::count());
        $this->assertGreaterThanOrEqual(60, Appointment::count());
        $this->assertGreaterThanOrEqual(50, Donation::count());
        $this->assertGreaterThanOrEqual(90, BloodUnit::count());
        $this->assertSame(30, BloodRequest::count());
    }

    public function test_test_accounts_have_the_right_roles(): void
    {
        $this->assertTrue(User::where('email', 'admin@bloodbank.test')->first()->hasRole('admin'));
        $this->assertTrue(User::where('email', 'tech@bloodbank.test')->first()->hasRole('technician'));
        $this->assertTrue(User::where('email', 'donor@bloodbank.test')->first()->hasRole('donor'));
        $this->assertTrue(User::where('email', 'donor2@bloodbank.test')->first()->hasRole('donor'));
    }

    public function test_donor_is_eligible_with_three_donations_and_a_confirmed_appointment(): void
    {
        $donor = Donor::whereRelation('user', 'email', 'donor@bloodbank.test')->firstOrFail();

        $this->assertSame(3, $donor->donations()->where('status', DonationStatus::Approved)->count());
        $this->assertTrue(Donor::eligibleOn(now())->whereKey($donor->id)->exists());
        $this->assertTrue(
            $donor->appointments()
                ->where('status', AppointmentStatus::Confirmed)
                ->where('scheduled_at', '>', now())
                ->exists()
        );
    }

    public function test_second_donor_is_not_eligible_because_of_a_recent_donation(): void
    {
        $donor = Donor::whereRelation('user', 'email', 'donor2@bloodbank.test')->firstOrFail();

        $this->assertFalse(Donor::eligibleOn(now())->whereKey($donor->id)->exists());
        $this->assertSame(20, (int) $donor->donations()->latest('donated_at')->first()->donated_at->startOfDay()->diffInDays(today()));
    }

    public function test_units_only_come_from_passed_screenings(): void
    {
        $unitsFromOtherDonations = BloodUnit::whereHas('donation', function ($query) {
            $query->where('status', '!=', DonationStatus::Approved)
                ->orWhereDoesntHave('screening', fn ($q) => $q->where('result', ScreeningResult::Passed));
        })->count();

        $this->assertSame(0, $unitsFromOtherDonations);
    }

    public function test_screened_donations_have_a_screening_and_collected_ones_do_not(): void
    {
        $this->assertSame(0, Donation::where('status', '!=', DonationStatus::Collected)->doesntHave('screening')->count());
        $this->assertSame(0, Donation::where('status', DonationStatus::Collected)->has('screening')->count());
        $this->assertGreaterThan(0, Donation::where('status', DonationStatus::Collected)->count());
    }

    public function test_issued_units_belong_to_fulfilled_or_partially_fulfilled_requests(): void
    {
        $issued = BloodUnit::where('status', BloodUnitStatus::Issued)->with('bloodRequest')->get();

        $this->assertNotEmpty($issued);

        foreach ($issued as $unit) {
            $this->assertContains($unit->bloodRequest?->status, [BloodRequestStatus::Fulfilled, BloodRequestStatus::PartiallyFulfilled]);
        }

        $this->assertSame(0, BloodUnit::whereNotNull('blood_request_id')->where('status', '!=', BloodUnitStatus::Issued)->count());
    }

    public function test_fulfilled_requests_got_exactly_the_units_they_asked_for(): void
    {
        $requests = BloodRequest::where('status', BloodRequestStatus::Fulfilled)->withCount('bloodUnits')->get();

        foreach ($requests as $request) {
            $this->assertSame($request->units_requested, $request->blood_units_count);
        }
    }

    public function test_some_units_expire_soon_and_some_are_expired(): void
    {
        $this->assertGreaterThan(0, BloodUnit::expiringWithin(7)->count());
        $this->assertGreaterThan(0, BloodUnit::where('status', BloodUnitStatus::Expired)->count());
        $this->assertSame(0, BloodUnit::where('status', BloodUnitStatus::Available)->where('expires_at', '<=', now())->count());
    }

    public function test_a_blood_type_is_under_the_low_stock_threshold(): void
    {
        $abNegative = BloodType::where('code', 'AB-')->value('id');

        $available = BloodUnit::available()
            ->where('blood_type_id', $abNegative)
            ->where('component', BloodComponent::RedCells)
            ->count();

        $this->assertLessThan(config('bloodbank.low_stock_threshold'), $available);
    }

    public function test_there_are_pending_approved_and_emergency_requests(): void
    {
        $this->assertGreaterThan(0, BloodRequest::where('status', BloodRequestStatus::Pending)->count());
        $this->assertGreaterThan(0, BloodRequest::where('status', BloodRequestStatus::Approved)->count());
        $this->assertGreaterThan(0, BloodRequest::where('status', BloodRequestStatus::Pending)->where('urgency', RequestUrgency::Emergency)->count());
    }

    public function test_donations_are_spread_over_the_last_twelve_months(): void
    {
        $months = Donation::where('donated_at', '>=', now()->subMonths(12))
            ->pluck('donated_at')
            ->map(fn ($date) => $date->format('Y-m'))
            ->unique();

        $this->assertGreaterThanOrEqual(11, $months->count());
    }

    public function test_no_donor_has_two_open_appointments(): void
    {
        $donorsWithTwoOpen = Appointment::open()
            ->select('donor_id')
            ->groupBy('donor_id')
            ->havingRaw('count(*) > 1')
            ->count();

        $this->assertSame(0, $donorsWithTwoOpen);
    }

    public function test_no_drive_is_booked_over_its_capacity(): void
    {
        $drives = BloodDrive::withCount(['appointments' => fn ($query) => $query->open()])->get();

        foreach ($drives as $drive) {
            $this->assertLessThanOrEqual($drive->capacity, $drive->appointments_count, $drive->title);
        }
    }
}
