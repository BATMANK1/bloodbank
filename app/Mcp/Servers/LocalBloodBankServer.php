<?php

namespace App\Mcp\Servers;

use App\Services\ApiTokenService;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * The same server for Claude Desktop, started with `php artisan mcp:start bloodbank`.
 * There is no HTTP request, so the user comes from the Sanctum token in the
 * BLOODBANK_MCP_TOKEN environment variable. Without a valid token of an
 * active user the server refuses to start.
 */
class LocalBloodBankServer extends BloodBankServer
{
    protected function boot(): void
    {
        $user = app(ApiTokenService::class)->userForToken(self::token());

        if ($user === null) {
            throw new RuntimeException(
                'BLOODBANK_MCP_TOKEN is missing or invalid. Create a token on your profile page (API tokens) and put it in the MCP client config.'
            );
        }

        Auth::setUser($user);
        app()->setLocale($user->locale ?: config('app.locale'));
    }

    /**
     * The token from the process environment (set by the MCP client config),
     * else from .env through config/bloodbank.php.
     */
    public static function token(): ?string
    {
        $token = getenv('BLOODBANK_MCP_TOKEN');

        return $token !== false && $token !== '' ? $token : config('bloodbank.mcp_token');
    }
}
