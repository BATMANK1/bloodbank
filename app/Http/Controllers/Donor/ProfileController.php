<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donor\UpdateOwnProfileRequest;
use App\Models\Donor;
use App\Services\DonorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My donor profile": the logged-in donor's own data only.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $this->authorize('usePortal', Donor::class);

        return view('donor.profile.edit', [
            'donor' => $request->user()->donor()->with(['user', 'bloodType'])->firstOrFail(),
        ]);
    }

    public function update(UpdateOwnProfileRequest $request, DonorService $donors): RedirectResponse
    {
        $donors->updateOwnProfile($request->user()->donor()->firstOrFail(), $request->validated());

        return redirect()->route('my.profile.edit')->with('success', __('portal.profile_updated'));
    }
}
