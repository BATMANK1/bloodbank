<?php

namespace Tests\Feature\Api;

use App\Models\Donor;
use App\Models\User;
use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Shared setup for the REST API tests: roles and blood types are seeded,
 * and helpers log in a user of a role through Sanctum.
 */
abstract class ApiTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
    }

    /**
     * Act as a new user with this role, authenticated like a bearer token.
     */
    protected function actingAsRole(string $role): User
    {
        $user = $this->userWithRole($role);
        Sanctum::actingAs($user);

        return $user;
    }

    /**
     * A user with the donor role and an adult donor profile that may donate today.
     *
     * @param  array<string, mixed>  $attributes  Donor attributes.
     */
    protected function donorUser(array $attributes = []): User
    {
        $user = $this->userWithRole('donor');
        Donor::factory()->for($user)->withBloodType('O+')->create([
            'date_of_birth' => '1990-01-01',
            'weight_kg' => 70,
            ...$attributes,
        ]);

        return $user->load('donor');
    }
}
