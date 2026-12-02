<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Models\Donor;
use App\Services\EligibilityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My eligibility": can I donate today, and if not, why and from when.
 */
class EligibilityController extends Controller
{
    public function __invoke(Request $request, EligibilityService $eligibility): View
    {
        $this->authorize('usePortal', Donor::class);

        $donor = $request->user()->donor()->with('lastDonation')->firstOrFail();

        return view('donor.eligibility', [
            'donor' => $donor,
            'eligibility' => $eligibility->check($donor),
        ]);
    }
}
