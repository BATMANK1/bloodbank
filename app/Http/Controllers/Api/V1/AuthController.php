<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\ApiTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Token login, logout and "who am I" (SPEC §6 auth endpoints).
 */
class AuthController extends Controller
{
    public function login(LoginRequest $request, ApiTokenService $tokens): JsonResponse
    {
        $token = $tokens->login(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('device_name'),
        );

        $user = $token->accessToken->tokenable->load('donor.bloodType');

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Revoke only the token used for this request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => __('api.logged_out')]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('donor.bloodType'));
    }
}
