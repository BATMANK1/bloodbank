<?php

namespace Tests\Feature\Admin;

use Database\Seeders\BloodTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodTypePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->seed(BloodTypeSeeder::class);
    }

    public function test_staff_see_the_types_and_both_matrices(): void
    {
        foreach (['admin', 'technician'] as $role) {
            $response = $this->actingAs($this->userWithRole($role))
                ->get(route('blood-types.index'))
                ->assertOk()
                ->assertSee('AB-')
                ->assertSee(__('blood_types.matrix_title.red_cells'))
                ->assertSee(__('blood_types.matrix_title.plasma'));

            // 27 red cell + 36 plasma compatible pairs, each with a text alternative.
            $this->assertSame(63, substr_count($response->getContent(), '<span class="visually-hidden">'.__('blood_types.compatible').'</span>'));
        }
    }

    public function test_donor_gets_403(): void
    {
        $this->actingAs($this->userWithRole('donor'))
            ->get(route('blood-types.index'))
            ->assertForbidden();
    }
}
