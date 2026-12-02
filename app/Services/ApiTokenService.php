<?php

namespace App\Services;

use App\Models\User;
use DateTimeInterface;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\NewAccessToken;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Sanctum personal access tokens, used by the REST API, the desktop app,
 * SOAP and MCP. Inactive users never get or use a token (SPEC §4 users).
 */
class ApiTokenService
{
    /**
     * Check e-mail and password and create a token named after the device.
     *
     * @throws ValidationException with a message under "email" when the login fails.
     */
    public function login(string $email, string $password, string $deviceName): NewAccessToken
    {
        $user = User::where('email', $email)->first();

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => __('auth.inactive')]);
        }

        return $user->createToken($deviceName);
    }

    /**
     * Create a token (profile page, Web Services Demo). The plain text is
     * shown only once. With $expiresAt the token stops working at that time.
     */
    public function create(User $user, string $name, ?DateTimeInterface $expiresAt = null): NewAccessToken
    {
        return $user->createToken($name, ['*'], $expiresAt);
    }

    /**
     * The active user a plain-text token belongs to, or null (unknown,
     * revoked or expired token, or a deactivated user). Used where Sanctum's
     * guard can't run: SOAP headers and the local MCP server.
     */
    public function userForToken(?string $plainTextToken): ?User
    {
        if (blank($plainTextToken)) {
            return null;
        }

        $token = PersonalAccessToken::findToken($plainTextToken);
        $user = $token?->tokenable;

        if (! $user instanceof User || ! $user->is_active) {
            return null;
        }

        $expiration = config('sanctum.expiration');
        if ($expiration && $token->created_at->lte(now()->subMinutes($expiration))) {
            return null;
        }

        if ($token->expires_at?->isPast()) {
            return null;
        }

        $token->forceFill(['last_used_at' => now()])->save();

        return $user->withAccessToken($token);
    }
}
