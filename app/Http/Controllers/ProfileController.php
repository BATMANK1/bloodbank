<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Shows the profile page. The forms on it post to Fortify's own routes
 * (user-profile-information.update and user-password.update); the API
 * tokens section posts to ApiTokenController.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
            'tokens' => $request->user()->tokens()->latest()->get(),
        ]);
    }
}
