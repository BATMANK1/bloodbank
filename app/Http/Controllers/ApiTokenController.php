<?php

namespace App\Http\Controllers;

use App\Http\Requests\CreateApiTokenRequest;
use App\Services\ApiTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * API tokens on the profile page (profile.manage-own): create one (the plain
 * text is flashed once) and revoke one. A user only reaches their own tokens.
 */
class ApiTokenController extends Controller
{
    public function store(CreateApiTokenRequest $request, ApiTokenService $tokens): RedirectResponse
    {
        $token = $tokens->create($request->user(), $request->validated('token_name'));

        return redirect()->route('profile.edit')
            ->with('success', __('api.tokens.created', ['name' => $token->accessToken->name]))
            ->with('newToken', $token->plainTextToken);
    }

    /**
     * Looking the token up through the user's own tokens gives a 404 for anyone else's.
     */
    public function destroy(Request $request, int $tokenId): RedirectResponse
    {
        $token = $request->user()->tokens()->findOrFail($tokenId);
        $token->delete();

        return redirect()->route('profile.edit')->with('success', __('api.tokens.revoked', ['name' => $token->name]));
    }
}
