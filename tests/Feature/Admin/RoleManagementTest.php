<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedRoles();
        $this->admin = $this->userWithRole('admin');
    }

    public function test_technician_and_donor_get_403(): void
    {
        $role = Role::findByName('donor');

        foreach (['technician', 'donor'] as $roleName) {
            $this->actingAs($this->userWithRole($roleName));

            $this->get(route('roles.index'))->assertForbidden();
            $this->get(route('roles.create'))->assertForbidden();
            $this->post(route('roles.store'), ['name' => 'x'])->assertForbidden();
            $this->get(route('roles.edit', $role))->assertForbidden();
            $this->put(route('roles.update', $role), [])->assertForbidden();
            $this->delete(route('roles.destroy', $role))->assertForbidden();
        }
    }

    public function test_index_lists_roles_with_user_counts(): void
    {
        $this->userWithRole('technician');
        $this->userWithRole('technician');

        $response = $this->actingAs($this->admin)->get(route('roles.index'))->assertOk();

        $response->assertSee(__('roles.names.technician'));
        $this->assertSame(2, $response->viewData('roles')->firstWhere('name', 'technician')->users_count);
    }

    public function test_edit_page_groups_permissions_by_module(): void
    {
        $this->actingAs($this->admin)
            ->get(route('roles.edit', Role::findByName('technician')))
            ->assertOk()
            ->assertSee(__('permissions.modules.inventory'))
            ->assertSee(__('permissions.descriptions.inventory.manage'))
            ->assertSee('value="inventory.view"', false);
    }

    public function test_admin_creates_a_role_and_its_users_get_the_permissions_at_once(): void
    {
        $this->actingAs($this->admin)
            ->post(route('roles.store'), [
                'name' => 'lab_supervisor',
                'permissions' => ['dashboard.view', 'screenings.record'],
            ])
            ->assertRedirect(route('roles.index'));

        $user = User::factory()->create();
        $user->assignRole('lab_supervisor');

        $this->assertTrue($user->can('screenings.record'));
        $this->assertFalse($user->can('users.manage'));
    }

    public function test_permission_changes_take_effect_immediately(): void
    {
        $technician = $this->userWithRole('technician');
        $this->assertTrue($technician->can('inventory.view'));

        $remaining = Role::findByName('technician')->permissions->pluck('name')->reject(fn ($name) => $name === 'inventory.view')->values()->all();

        $this->actingAs($this->admin)
            ->put(route('roles.update', Role::findByName('technician')), [
                'name' => 'technician',
                'permissions' => $remaining,
            ])
            ->assertRedirect(route('roles.index'));

        $this->actingAs(User::find($technician->id))
            ->get(route('blood-types.index'))
            ->assertForbidden();
    }

    public function test_validation_errors(): void
    {
        $this->actingAs($this->admin)
            ->post(route('roles.store'), ['name' => 'Bad Name!', 'permissions' => ['no.such.permission']])
            ->assertSessionHasErrors(['name', 'permissions.0']);

        $this->post(route('roles.store'), ['name' => 'technician'])
            ->assertSessionHasErrors(['name']);
    }

    public function test_built_in_roles_cannot_be_renamed(): void
    {
        $this->actingAs($this->admin)
            ->put(route('roles.update', Role::findByName('donor')), ['name' => 'blood_giver', 'permissions' => []])
            ->assertSessionHasErrors(['name' => __('roles.protected_name')]);
    }

    public function test_admin_cannot_remove_roles_manage_from_their_own_role(): void
    {
        $this->actingAs($this->admin)
            ->put(route('roles.update', Role::findByName('admin')), ['name' => 'admin', 'permissions' => ['dashboard.view']])
            ->assertSessionHasErrors(['permissions' => __('roles.cannot_lock_out')]);

        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('roles.manage'));
    }

    public function test_built_in_roles_cannot_be_deleted(): void
    {
        foreach (['admin', 'technician', 'donor'] as $name) {
            $this->actingAs($this->admin)
                ->delete(route('roles.destroy', Role::findByName($name)))
                ->assertForbidden();
        }

        $this->assertSame(3, Role::count());
    }

    public function test_custom_role_is_deleted_only_when_nobody_has_it(): void
    {
        $role = Role::create(['name' => 'auditor', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($this->admin)
            ->delete(route('roles.destroy', $role))
            ->assertSessionHas('error', __('roles.still_in_use'));
        $this->assertNotNull(Role::where('name', 'auditor')->first());

        $user->removeRole($role);

        $this->delete(route('roles.destroy', $role))->assertRedirect(route('roles.index'));
        $this->assertNull(Role::where('name', 'auditor')->first());
    }
}
