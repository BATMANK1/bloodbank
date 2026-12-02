<?php

namespace App\Http\Controllers\Staff;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\ScreeningRequest;
use App\Models\BloodType;
use App\Models\Donation;
use App\Services\InventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Lab screening (screenings.record): donations waiting for results and the
 * results form.
 */
class ScreeningController extends Controller
{
    public function index(): View
    {
        $donations = Donation::query()
            ->with(['donor.user', 'donor.bloodType'])
            ->where('status', DonationStatus::Collected)
            ->whereDoesntHave('screening')
            ->oldest('donated_at')
            ->paginate(20);

        return view('staff.screenings.index', ['donations' => $donations]);
    }

    public function create(Donation $donation): View|RedirectResponse
    {
        $this->authorize('screen', $donation);

        if ($donation->status !== DonationStatus::Collected) {
            return redirect()->route('donations.show', $donation)->with('error', __('screenings.errors.already_screened'));
        }

        $donation->load(['donor.user', 'donor.bloodType']);

        return view('staff.screenings.create', [
            'donation' => $donation,
            'bloodTypes' => BloodType::orderBy('id')->pluck('code', 'id'),
            'canSeparate' => $donation->donation_type === DonationType::WholeBlood,
        ]);
    }

    public function store(ScreeningRequest $request, Donation $donation, InventoryService $inventory): RedirectResponse
    {
        $screening = $inventory->recordScreening($donation, $request->validated(), $request->user());

        return redirect()->route('donations.show', $donation)
            ->with('success', __('screenings.saved_'.$screening->result->value));
    }
}
