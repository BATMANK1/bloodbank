<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Services\RoleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * Roles & Permissions page (roles.manage).
 */
class RoleController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Role::class);

        return view('admin.roles.index', [
            'roles' => Role::withCount(['users', 'permissions'])->orderBy('id')->get(),
        ]);
    }

    public function create(RoleService $roles): View
    {
        $this->authorize('create', Role::class);

        return view('admin.roles.create', [
            'modules' => $roles->permissionsByModule(),
        ]);
    }

    public function store(RoleRequest $request, RoleService $roles): RedirectResponse
    {
        $role = $roles->create($request->validated('name'), $request->validated('permissions', []));

        return redirect()->route('roles.index')->with('success', __('roles.created', ['name' => RoleService::label($role->name)]));
    }

    public function edit(Role $role, RoleService $roles): View
    {
        $this->authorize('update', $role);

        return view('admin.roles.edit', [
            'role' => $role,
            'modules' => $roles->permissionsByModule(),
            'granted' => $role->permissions()->pluck('name')->all(),
        ]);
    }

    public function update(RoleRequest $request, Role $role, RoleService $roles): RedirectResponse
    {
        $roles->update($role, $request->validated('name'), $request->validated('permissions', []));

        return redirect()->route('roles.index')->with('success', __('roles.updated', ['name' => RoleService::label($role->name)]));
    }

    public function destroy(Role $role, RoleService $roles): RedirectResponse
    {
        $this->authorize('delete', $role);

        try {
            $roles->delete($role);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('roles.index')->with('success', __('roles.deleted', ['name' => RoleService::label($role->name)]));
    }
}
