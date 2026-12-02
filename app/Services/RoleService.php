<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles and their permissions, edited on the Roles & Permissions page.
 * Every change clears spatie's permission cache so it takes effect at once.
 */
class RoleService
{
    /**
     * @param  list<string>  $permissions
     */
    public function create(string $name, array $permissions): Role
    {
        $role = DB::transaction(function () use ($name, $permissions): Role {
            $role = Role::create(['name' => $name, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);

            return $role;
        });

        $this->clearCache();

        return $role;
    }

    /**
     * @param  list<string>  $permissions
     */
    public function update(Role $role, string $name, array $permissions): void
    {
        DB::transaction(function () use ($role, $name, $permissions): void {
            $role->update(['name' => $name]);
            $role->syncPermissions($permissions);
        });

        $this->clearCache();
    }

    /**
     * Delete a role that nobody has any more.
     *
     * @throws ValidationException when users still have the role
     */
    public function delete(Role $role): void
    {
        if ($role->users()->exists()) {
            throw ValidationException::withMessages(['role' => __('roles.still_in_use')]);
        }

        $role->delete();
        $this->clearCache();
    }

    /**
     * Permissions grouped by module ("donors" for "donors.view"), in the
     * order of config/permissions.php.
     *
     * @return array<string, list<string>>
     */
    public function permissionsByModule(): array
    {
        $names = array_keys(config('permissions.matrix'));
        $extra = Permission::whereNotIn('name', $names)->orderBy('name')->pluck('name')->all();

        $groups = [];
        foreach ([...$names, ...$extra] as $name) {
            $groups[Str::before($name, '.')][] = $name;
        }

        return $groups;
    }

    /**
     * Translated role name, or a readable version of a custom role's name.
     */
    public static function label(string $name): string
    {
        return Lang::has("roles.names.$name") ? __("roles.names.$name") : Str::headline($name);
    }

    private function clearCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
