<?php

namespace App\Http\Controllers;

use App\Services\TelegramLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Connect Telegram" on the profile page (profile.manage-own, SPEC §12):
 * show a one-time code for /link, or disconnect the chat.
 */
class TelegramLinkController extends Controller
{
    public function store(Request $request, TelegramLinkService $links): RedirectResponse
    {
        return redirect()->route('profile.edit')
            ->with('telegramCode', $links->createCode($request->user()));
    }

    public function destroy(Request $request, TelegramLinkService $links): RedirectResponse
    {
        $links->unlink($request->user());

        return redirect()->route('profile.edit')->with('success', __('telegram.profile.disconnected'));
    }
}
