<?php

namespace App\Http\Controllers;

use App\Http\Requests\SwitchLocaleRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the chosen language in the session and, for a logged-in user, on
 * their account (so it is used again at the next login), then reloads the page.
 */
class LocaleController extends Controller
{
    public function __invoke(SwitchLocaleRequest $request): RedirectResponse
    {
        $locale = $request->validated('locale');

        $request->session()->put('locale', $locale);
        $request->user()?->update(['locale' => $locale]);

        return back();
    }
}
