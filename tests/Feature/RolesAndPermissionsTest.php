<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_builds_every_role_and_permission_from_the_matrix(): void
    {
        $this->seedRoles();

        $matrix = config('permissions.matrix');

        $this->assertSame(count($matrix), Permission::count());
        $this->assertEqualsCanonicalizing(config('permissions.roles'), Role::pluck('name')->all());

        foreach ($matrix as $permission => $roles) {
            foreach (config('permissions.roles') as $role) {
                $this->assertSame(
                    in_array($role, $roles, true),
                    Role::findByName($role)->hasPermissionTo($permission),
                    "Role [$role] and permission [$permission] do not match the matrix.",
                );
            }
        }
    }

    public function test_seeder_can_run_twice(): void
    {
        $this->seedRoles();
        $this->seedRoles();

        $this->assertSame(count(config('permissions.matrix')), Permission::count());
    }

    public function test_admin_has_no_bypass_beyond_the_matrix(): void
    {
        $this->seedRoles();

        $admin = $this->userWithRole('admin');

        $this->assertTrue($admin->can('users.manage'));
        $this->assertFalse($admin->can('appointments.book-own'));
        $this->assertFalse($admin->can('donations.view-own'));
    }

    public function test_sidebar_links_follow_permissions(): void
    {
        $this->seedRoles();

        $this->actingAs($this->userWithRole('donor'))
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(__('app.nav.dashboard'))
            ->assertSee(__('app.nav.profile'))
            ->assertSee(__('app.dashboard.role_intro.donor'));
    }

    public function test_rbac_matrix_prints_the_roles_and_permissions_from_the_database(): void
    {
        $this->seedRoles();
        Role::create(['name' => 'auditor'])->givePermissionTo('reports.view');

        $this->artisan('rbac:matrix')
            ->expectsOutputToContain('| Permission | Meaning | admin | technician | donor | auditor |')
            ->expectsOutputToContain('| `requests.approve` | '.__('permissions.descriptions.requests.approve').' | ✓ |  |  |  |')
            ->expectsOutputToContain('| `reports.view` | '.__('permissions.descriptions.reports.view').' | ✓ | ✓ |  | ✓ |')
            ->assertSuccessful();
    }
}
