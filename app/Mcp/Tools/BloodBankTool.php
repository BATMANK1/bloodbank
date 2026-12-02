<?php

namespace App\Mcp\Tools;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

/**
 * Base class of the Blood Bank MCP tools (SPEC §11).
 *
 * A tool names the permission it needs. It is only listed for users with
 * that permission (shouldRegister) and checks it again when called. Tools
 * call our services, so business rules live in one place; a rule violation
 * (ValidationException) becomes an MCP error message automatically.
 */
abstract class BloodBankTool extends Tool
{
    /** The permission needed to see and use this tool. */
    protected string $permission = '';

    public function shouldRegister(Request $request): bool
    {
        $user = $request->user();

        return $user instanceof User && $this->allows($user);
    }

    /**
     * May this user use the tool? Tools with a more complex rule override it.
     */
    protected function allows(User $user): bool
    {
        return $user->can($this->permission);
    }

    /**
     * The calling user, or an authorization error when they lack the permission.
     *
     * @throws AuthorizationException
     */
    protected function authorizedUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User || ! $this->allows($user)) {
            throw new AuthorizationException(__('api.errors.forbidden'));
        }

        return $user;
    }

    /**
     * Readable text for the AI plus the same data as structured content.
     *
     * @param  array<string, mixed>  $data
     */
    protected function reply(string $text, array $data): ResponseFactory
    {
        return Response::make(Response::text($text))->withStructuredContent($data);
    }
}
