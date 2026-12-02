<?php

namespace App\Http\Controllers\Staff;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\DeferralRequest;
use App\Http\Requests\Staff\DonorRequest;
use App\Models\BloodType;
use App\Models\Donor;
use App\Services\DonorService;
use App\Services\EligibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff donor management (donors.*): list, walk-in registration, profile,
 * deferrals and soft delete.
 */
class DonorController extends Controller
{
    private const SORTABLE = ['donor_code', 'city', 'date_of_birth', 'created_at'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Donor::class);

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'donor_code';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';
        $search = $request->query('search');
        $bloodType = $request->query('blood_type');

        $donors = Donor::query()
            ->with(['user', 'bloodType', 'lastDonation'])
            ->when(filled($search), fn ($query) => $query->where(fn ($q) => $q
                ->where('donor_code', 'like', "%$search%")
                ->orWhere('national_id', 'like', "%$search%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$search%"))))
            ->when($bloodType === 'unknown', fn ($query) => $query->whereNull('blood_type_id'))
            ->when(is_numeric($bloodType), fn ($query) => $query->where('blood_type_id', $bloodType))
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->query('city')))
            ->when($request->query('eligible') === 'yes', fn ($query) => $query->eligibleOn(now()))
            ->when($request->query('eligible') === 'no', fn ($query) => $query->notEligibleOn(now()))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('staff.donors.index', [
            'donors' => $donors,
            'bloodTypes' => BloodType::orderBy('id')->pluck('code', 'id'),
            'cities' => config('bloodbank.cities'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Donor::class);

        return view('staff.donors.create', [
            'donor' => new Donor,
            'genderOptions' => Gender::options(),
        ]);
    }

    public function store(DonorRequest $request, DonorService $donors): RedirectResponse
    {
        $donor = $donors->register($request->validated());

        return redirect()->route('donors.show', $donor)
            ->with('success', __('donors.created', ['code' => $donor->donor_code]));
    }

    public function show(Donor $donor, EligibilityService $eligibility): View
    {
        $this->authorize('view', $donor);

        $donor->load([
            'user',
            'bloodType',
            'donations' => fn ($query) => $query->latest('donated_at'),
            'appointments' => fn ($query) => $query->with('bloodDrive')->latest('scheduled_at'),
        ]);

        return view('staff.donors.show', [
            'donor' => $donor,
            'eligibility' => $eligibility->check($donor),
        ]);
    }

    public function edit(Donor $donor): View
    {
        $this->authorize('update', $donor);

        $donor->load('user');

        return view('staff.donors.edit', [
            'donor' => $donor,
            'genderOptions' => Gender::options(),
        ]);
    }

    public function update(DonorRequest $request, Donor $donor, DonorService $donors): RedirectResponse
    {
        $donors->update($donor, $request->validated());

        return redirect()->route('donors.show', $donor)->with('success', __('donors.updated', ['code' => $donor->donor_code]));
    }

    public function defer(DeferralRequest $request, Donor $donor, DonorService $donors): RedirectResponse
    {
        $donors->defer($donor, CarbonImmutable::parse($request->validated('deferred_until')), $request->validated('deferral_reason'));

        return redirect()->route('donors.show', $donor)->with('success', __('donors.deferred', ['code' => $donor->donor_code]));
    }

    public function clearDeferral(Donor $donor, DonorService $donors): RedirectResponse
    {
        $this->authorize('defer', $donor);

        $donors->clearDeferral($donor);

        return redirect()->route('donors.show', $donor)->with('success', __('donors.deferral_cleared', ['code' => $donor->donor_code]));
    }

    public function destroy(Donor $donor, DonorService $donors): RedirectResponse
    {
        $this->authorize('delete', $donor);

        $donors->delete($donor);

        return redirect()->route('donors.index')->with('success', __('donors.deleted', ['code' => $donor->donor_code]));
    }
}
