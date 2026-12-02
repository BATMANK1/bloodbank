<?php

namespace Tests\Feature\Api;

use App\Models\Donation;
use App\Models\Donor;

/**
 * Staff donor endpoints: list with filters, register, show, update.
 */
class DonorApiTest extends ApiTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function donorData(array $overrides = []): array
    {
        return [
            'name' => 'Walk In Donor',
            'email' => 'walkin@example.test',
            'phone' => '0551234567',
            'national_id' => '1098765432',
            'gender' => 'female',
            'date_of_birth' => '1995-05-05',
            'weight_kg' => 60,
            'city' => 'Yanbu',
            'address' => null,
            ...$overrides,
        ];
    }

    public function test_staff_list_donors_with_filters(): void
    {
        $eligible = Donor::factory()->withBloodType('A+')->create(['city' => 'Yanbu', 'date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        $recent = Donor::factory()->withBloodType('A+')->create(['city' => 'Jeddah', 'date_of_birth' => '1990-01-01', 'weight_kg' => 70]);
        Donation::factory()->for($recent)->approved()->daysAgo(10)->create();
        Donor::factory()->withBloodType('B-')->create(['city' => 'Yanbu']);

        $this->actingAsRole('technician');

        $this->getJson('/api/v1/donors')->assertOk()->assertJsonCount(3, 'data')->assertJsonStructure(['data', 'links', 'meta' => ['current_page', 'total']]);

        $this->getJson('/api/v1/donors?blood_type='.urlencode('A+'))->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/donors?blood_type='.urlencode('A+').'&city=Yanbu')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $eligible->id);
        $this->getJson('/api/v1/donors?blood_type='.urlencode('A+').'&eligible=0')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $recent->id);
        $this->getJson('/api/v1/donors?blood_type=Z&eligible=maybe')->assertUnprocessable()->assertJsonValidationErrors(['blood_type', 'eligible']);
    }

    public function test_staff_register_and_update_a_donor(): void
    {
        $this->actingAsRole('technician');

        $id = $this->postJson('/api/v1/donors', $this->donorData())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Walk In Donor')
            ->assertJsonPath('data.gender.value', 'female')
            ->assertJsonPath('data.date_of_birth', '1995-05-05')
            ->json('data.id');

        $this->putJson("/api/v1/donors/$id", $this->donorData(['city' => 'Taif', 'weight_kg' => 65]))
            ->assertOk()
            ->assertJsonPath('data.city', 'Taif')
            ->assertJsonPath('data.weight_kg', 65);

        $this->postJson('/api/v1/donors', $this->donorData(['national_id' => '12', 'city' => 'Paris']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['national_id', 'city', 'email']);
    }

    public function test_show_includes_the_eligibility_result(): void
    {
        $donor = Donor::factory()->create(['date_of_birth' => '1990-01-01', 'weight_kg' => 45]);
        $this->actingAsRole('technician');

        $this->getJson("/api/v1/donors/{$donor->id}")
            ->assertOk()
            ->assertJsonPath('data.donor_code', $donor->donor_code)
            ->assertJsonPath('data.eligibility.eligible', false)
            ->assertJsonPath('data.eligibility.next_eligible_date', null);
    }

    public function test_donors_and_guests_cannot_use_the_staff_donor_endpoints(): void
    {
        $donor = Donor::factory()->create();

        $this->getJson('/api/v1/donors')->assertUnauthorized();

        $this->actingAsRole('donor');
        $this->getJson('/api/v1/donors')->assertForbidden();
        $this->getJson("/api/v1/donors/{$donor->id}")->assertForbidden();
        $this->postJson('/api/v1/donors', $this->donorData())->assertForbidden();
        $this->putJson("/api/v1/donors/{$donor->id}", $this->donorData())->assertForbidden();
    }
}
