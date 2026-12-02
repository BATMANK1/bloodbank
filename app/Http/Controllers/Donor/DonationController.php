<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * "My donations": the logged-in donor's history. Screening details are
 * never loaded here; a rejected donation only says "please contact us".
 */
class DonationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewOwn', Donation::class);

        $donations = $request->user()->donor()->firstOrFail()
            ->donations()
            ->latest('donated_at')
            ->paginate(10, ['id', 'donor_id', 'donated_at', 'donation_type', 'volume_ml', 'status']);

        return view('donor.donations.index', ['donations' => $donations]);
    }
}
