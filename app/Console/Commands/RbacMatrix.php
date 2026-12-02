<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Lang;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Prints the role × permission table from the database as Markdown
 * (used for docs/RBAC.md). It reads the database, not config/permissions.php,
 * so roles added on the Roles & Permissions page are included.
 */
class RbacMatrix extends Command
{
    protected $signature = 'rbac:matrix {--lang=en : Language of the permission descriptions}';

    protected $description = 'Print the role and permission matrix as a Markdown table';

    public function handle(): int
    {
        $locale = (string) $this->option('lang');
        $roles = Role::with('permissions')->orderBy('id')->get();
        $permissions = Permission::orderBy('id')->pluck('name');

        $lines = [
            '| Permission | Meaning | '.$roles->pluck('name')->implode(' | ').' |',
            '|---|---|'.str_repeat(':-:|', $roles->count()),
        ];

        foreach ($permissions as $permission) {
            $key = 'permissions.descriptions.'.$permission;
            $meaning = Lang::has($key, $locale) ? __($key, [], $locale) : '';

            $cells = $roles->map(fn (Role $role) => $role->permissions->contains('name', $permission) ? '✓' : '');

            $lines[] = "| `{$permission}` | {$meaning} | ".$cells->implode(' | ').' |';
        }

        $this->line(implode(PHP_EOL, $lines));

        return self::SUCCESS;
    }
}
