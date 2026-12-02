<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Builds the roles and permissions from config/permissions.php (SPEC §3).
 * Safe to run more than once: it creates what is missing and re-syncs the
 * built-in roles to the matrix.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $matrix = config('permissions.matrix');

        foreach (array_keys($matrix) as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        // DatabaseSeeder disables model events, so the package can't reset
        // its cache by itself: reload it so the new permissions are found.
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (config('permissions.roles') as $roleName) {
            $permissions = array_keys(array_filter(
                $matrix,
                fn (array $roles): bool => in_array($roleName, $roles, true),
            ));

            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
