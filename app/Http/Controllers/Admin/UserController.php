<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\RoleService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

/**
 * User accounts (users.manage): list, create staff, edit, activate/deactivate
 * and send a password reset link.
 */
class UserController extends Controller
{
    private const SORTABLE = ['name', 'email', 'created_at'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $users = User::query()
            ->with('roles')
            ->search($request->query('search'))
            ->when($request->filled('role'), fn ($query) => $query->whereHas('roles', fn ($q) => $q->where('name', $request->query('role'))))
            ->when($request->query('status') === 'active', fn ($query) => $query->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('admin.users.create', [
            'roleOptions' => $this->roleOptions(withDefaultRole: false),
        ]);
    }

    public function store(StoreUserRequest $request, UserService $users): RedirectResponse
    {
        $user = $users->createStaff($request->validated());

        return redirect()->route('users.index')->with('success', __('users.created', ['name' => $user->name]));
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $user->load('roles');

        return view('admin.users.edit', [
            'user' => $user,
            'roleOptions' => $this->roleOptions(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, UserService $users): RedirectResponse
    {
        $users->update($user, $request->validated());

        return redirect()->route('users.index')->with('success', __('users.updated', ['name' => $user->name]));
    }

    public function toggleActive(User $user, UserService $users): RedirectResponse
    {
        $this->authorize('toggleActive', $user);

        $users->setActive($user, ! $user->is_active);

        return back()->with('success', __($user->is_active ? 'users.activated' : 'users.deactivated', ['name' => $user->name]));
    }

    public function resetPassword(User $user, UserService $users): RedirectResponse
    {
        $this->authorize('resetPassword', $user);

        $status = $users->sendPasswordResetLink($user);

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', __('users.reset_link_sent', ['email' => $user->email]))
            : back()->with('error', __($status));
    }

    /**
     * @return array<string, string> role name => translated label
     */
    private function roleOptions(bool $withDefaultRole = true): array
    {
        return Role::orderBy('id')
            ->pluck('name')
            ->reject(fn (string $name) => ! $withDefaultRole && $name === config('permissions.default_role'))
            ->mapWithKeys(fn (string $name) => [$name => RoleService::label($name)])
            ->all();
    }
}
