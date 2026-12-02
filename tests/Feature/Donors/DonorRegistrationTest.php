<?php

namespace Tests\Feature\Donors;

use App\Models\Donor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DonorRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
    }

    /**
     * @return array<string, string>
     */
    private function validInput(array $overrides = []): array
    {
        return [
            'name' => 'Huda Alzahrani',
            'email' => 'huda@example.com',
            'phone' => '0551234567',
            'password' => 'secret-password-1',
            'password_confirmation' => 'secret-password-1',
            'national_id' => '1122334455',
            'gender' => 'female',
            'date_of_birth' => '1998-04-12',
            'weight_kg' => '62.5',
            'city' => 'Jeddah',
            'address' => 'Al Rawdah street',
            ...$overrides,
        ];
    }

    public function test_the_register_form_asks_for_the_donor_profile(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="national_id"', false)
            ->assertSee('name="gender"', false)
            ->assertSee('name="date_of_birth"', false)
            ->assertSee('name="weight_kg"', false)
            ->assertSee('name="city"', false);
    }

    public function test_registration_creates_the_user_the_role_and_the_donor_profile_with_a_code(): void
    {
        Donor::factory()->create(['donor_code' => 'DN-00041']);

        $this->post('/register', $this->validInput())->assertRedirect('/dashboard');

        $user = User::where('email', 'huda@example.com')->firstOrFail();
        $donor = $user->donor()->firstOrFail();

        $this->assertTrue($user->hasRole('donor'));
        $this->assertSame('DN-00042', $donor->donor_code);
        $this->assertSame('1122334455', $donor->national_id);
        $this->assertSame('1998-04-12', $donor->date_of_birth->toDateString());
        $this->assertSame('62.50', $donor->weight_kg);
        $this->assertSame('Jeddah', $donor->city);
        $this->assertNull($donor->blood_type_id);
    }

    public function test_a_used_national_id_is_rejected_and_no_user_is_created(): void
    {
        Donor::factory()->create(['national_id' => '1122334455']);

        $this->post('/register', $this->validInput())->assertSessionHasErrors('national_id');

        $this->assertDatabaseMissing('users', ['email' => 'huda@example.com']);
        $this->assertGuest();
    }

    public function test_profile_fields_are_validated(): void
    {
        $this->post('/register', $this->validInput([
            'national_id' => '12345',
            'gender' => 'other',
            'date_of_birth' => now()->addDay()->toDateString(),
            'weight_kg' => 'heavy',
            'city' => 'Atlantis',
        ]))->assertSessionHasErrors(['national_id', 'gender', 'date_of_birth', 'weight_kg', 'city']);

        $this->assertSame(0, User::count());
    }
}
