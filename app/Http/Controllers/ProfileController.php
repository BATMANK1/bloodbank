<?php

namespace App\Http\Controllers;

use App\Services\TelegramLinkService;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shows the profile page. The forms on it post to Fortify's own routes
 * (user-profile-information.update and user-password.update); the API
 * tokens section posts to ApiTokenController and the Telegram section to
 * TelegramLinkController.
 */
class ProfileController extends Controller
{
    public function edit(Request $request, TelegramService $telegram): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'tokens' => $request->user()->tokens()->latest()->get(),
            'telegramConfigured' => $telegram->isConfigured(),
            'telegramCodeMinutes' => TelegramLinkService::CODE_MINUTES,
        ]);
    }
}
