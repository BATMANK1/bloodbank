<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

/**
 * Account management by an administrator (users.manage).
 */
class UserService
{
    /**
     * Create a staff account with one role.
     *
     * @param  array{name: string, email: string, phone?: string|null, role: string, password: string}  $data
     */
    public function createStaff(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
            ]);

            $user->syncRoles([$data['role']]);

            return $user;
        });
    }

    /**
     * Update contact details and replace the user's role.
     *
     * @param  array{name: string, email: string, phone?: string|null, role: string}  $data
     */
    public function update(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data): void {
            $user->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);

            $user->syncRoles([$data['role']]);
        });
    }

    /**
     * Activate or deactivate an account. Deactivating also revokes all API
     * tokens, so the desktop app, SOAP and MCP stop working at once.
     */
    public function setActive(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            $user->update(['is_active' => $active]);

            if (! $active) {
                $user->tokens()->delete();
            }
        });
    }

    /**
     * Email the user a password reset link (written to the log in this project).
     *
     * @return string The password broker status, e.g. Password::RESET_LINK_SENT.
     */
    public function sendPasswordResetLink(User $user): string
    {
        return Password::broker()->sendResetLink(['email' => $user->email]);
    }
}
