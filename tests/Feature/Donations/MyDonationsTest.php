<?php

namespace Tests\Feature\Donations;

use App\Models\Donation;
use App\Models\Donor;
use App\Models\Screening;
use App\Models\User;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyDonationsTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Donor $donor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
        $this->user = $this->userWithRole('donor');
        $this->donor = Donor::factory()->for($this->user)->create();
    }

    public function test_a_donor_sees_their_own_donations_with_a_thank_you(): void
    {
        $mine = Donation::factory()->for($this->donor)->approved()->daysAgo(40)->create();
        $other = Donation::factory()->approved()->create();

        $donations = $this->actingAs($this->user)
            ->get(route('my.donations.index'))
            ->assertOk()
            ->assertSee(__('donations.thank_you'))
            ->assertSee(__('donations.status_for_donor.approved'))
            ->viewData('donations');

        $this->assertSame([$mine->id], $donations->pluck('id')->all());
        $this->assertNotContains($other->id, $donations->pluck('id'));
    }

    public function test_a_donor_never_sees_screening_details(): void
    {
        $donation = Donation::factory()->for($this->donor)->rejected()->daysAgo(10)->create();
        Screening::factory()->failed('hiv')->for($donation)->create(['notes' => 'Secret lab note']);

        $this->actingAs($this->user)
            ->get(route('my.donations.index'))
            ->assertOk()
            ->assertSee(__('donations.status_for_donor.rejected'))
            ->assertDontSee('HIV')
            ->assertDontSee('Secret lab note')
            ->assertDontSee(__('screenings.reactive'))
            ->assertDontSee(__('enums.screening_result.failed'));
    }

    public function test_a_donor_gets_403_on_the_staff_donation_page_of_their_own_donation(): void
    {
        $donation = Donation::factory()->for($this->donor)->create();

        $this->actingAs($this->user)->get(route('donations.show', $donation))->assertForbidden();
    }

    public function test_staff_cannot_open_my_donations(): void
    {
        $this->actingAs($this->userWithRole('technician'))->get(route('my.donations.index'))->assertForbidden();
    }
}
