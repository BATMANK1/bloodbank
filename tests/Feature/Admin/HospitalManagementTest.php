<?php

namespace Tests\Feature\Admin;

use App\Models\Hospital;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HospitalManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->admin = $this->userWithRole('admin');
    }

    /**
     * @return array<string, mixed>
     */
    private function validData(array $overrides = []): array
    {
        return [
            'name' => 'Yanbu Test Hospital',
            'city' => 'Yanbu',
            'phone' => '0141234567',
            'email' => 'contact@hospital.example.com',
            'address' => 'King Abdulaziz Road',
            'is_active' => '1',
            ...$overrides,
        ];
    }

    public function test_donor_gets_403_on_every_hospital_route(): void
    {
        $hospital = Hospital::factory()->create();
        $this->actingAs($this->userWithRole('donor'));

        $this->get(route('hospitals.index'))->assertForbidden();
        $this->get(route('hospitals.show', $hospital))->assertForbidden();
        $this->get(route('hospitals.create'))->assertForbidden();
        $this->post(route('hospitals.store'), $this->validData())->assertForbidden();
        $this->delete(route('hospitals.destroy', $hospital))->assertForbidden();
    }

    public function test_technician_can_view_but_not_manage(): void
    {
        $hospital = Hospital::factory()->create(['name' => 'Seen Hospital']);
        $this->actingAs($this->userWithRole('technician'));

        $this->get(route('hospitals.index'))->assertOk()->assertSee('Seen Hospital')->assertDontSee(route('hospitals.create'));
        $this->get(route('hospitals.show', $hospital))->assertOk();
        $this->get(route('hospitals.create'))->assertForbidden();
        $this->post(route('hospitals.store'), $this->validData())->assertForbidden();
        $this->get(route('hospitals.edit', $hospital))->assertForbidden();
        $this->put(route('hospitals.update', $hospital), $this->validData())->assertForbidden();
        $this->delete(route('hospitals.destroy', $hospital))->assertForbidden();
    }

    public function test_search_and_filters(): void
    {
        Hospital::factory()->create(['name' => 'Alpha Clinic', 'city' => 'Yanbu']);
        Hospital::factory()->create(['name' => 'Beta Center', 'city' => 'Jeddah', 'is_active' => false]);

        $this->actingAs($this->admin);

        $this->get(route('hospitals.index', ['search' => 'Alpha']))->assertSee('Alpha Clinic')->assertDontSee('Beta Center');
        $this->get(route('hospitals.index', ['city' => 'Jeddah']))->assertSee('Beta Center')->assertDontSee('Alpha Clinic');
        $this->get(route('hospitals.index', ['status' => 'inactive']))->assertSee('Beta Center')->assertDontSee('Alpha Clinic');
        $this->get(route('hospitals.index', ['sort' => 'name', 'direction' => 'desc']))->assertSeeInOrder(['Beta Center', 'Alpha Clinic']);
    }

    public function test_admin_creates_a_hospital_with_a_generated_code(): void
    {
        Hospital::factory()->create(['code' => 'HSP-004']);

        $this->actingAs($this->admin)
            ->post(route('hospitals.store'), $this->validData())
            ->assertSessionHasNoErrors();

        $hospital = Hospital::where('name', 'Yanbu Test Hospital')->firstOrFail();
        $this->assertSame('HSP-005', $hospital->code);
        $this->assertTrue($hospital->is_active);
    }

    public function test_store_validation(): void
    {
        $this->actingAs($this->admin)
            ->post(route('hospitals.store'), ['name' => '', 'city' => 'Paris', 'phone' => 'abc', 'email' => 'not-email'])
            ->assertSessionHasErrors(['name', 'city', 'phone', 'email']);
    }

    public function test_admin_updates_a_hospital_and_can_deactivate_it(): void
    {
        $hospital = Hospital::factory()->create();

        $this->actingAs($this->admin)->get(route('hospitals.edit', $hospital))->assertOk();

        $this->put(route('hospitals.update', $hospital), $this->validData(['name' => 'Renamed Hospital', 'is_active' => null]))
            ->assertRedirect(route('hospitals.show', $hospital));

        $hospital->refresh();
        $this->assertSame('Renamed Hospital', $hospital->name);
        $this->assertFalse($hospital->is_active);
    }

    public function test_admin_soft_deletes_a_hospital(): void
    {
        $hospital = Hospital::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('hospitals.destroy', $hospital))
            ->assertRedirect(route('hospitals.index'));

        $this->assertSoftDeleted($hospital);
        $this->get(route('hospitals.show', $hospital))->assertNotFound();
    }
}
