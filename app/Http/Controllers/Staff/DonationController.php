<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Exceptions\DonationRefusedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\RecordDonationRequest;
use App\Models\Appointment;
use App\Models\Donation;
use App\Models\Donor;
use App\Services\DonationService;
use App\Services\EligibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff donations: list (donations.view-all), record (donations.record) and
 * the detail page with screening and units.
 */
class DonationController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Donation::class);

        $search = $request->query('search');

        $donations = Donation::query()
            ->with(['donor.user', 'screening'])
            ->when(DonationStatus::tryFrom((string) $request->query('status')), fn ($query, $status) => $query->where('status', $status))
            ->when(DonationType::tryFrom((string) $request->query('type')), fn ($query, $type) => $query->where('donation_type', $type))
            ->when($request->date('from'), fn ($query, $from) => $query->where('donated_at', '>=', $from->startOfDay()))
            ->when($request->date('to'), fn ($query, $to) => $query->where('donated_at', '<=', $to->endOfDay()))
            ->when(filled($search), fn ($query) => $query->whereHas('donor', fn ($donor) => $donor
                ->where('donor_code', 'like', "%$search%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$search%"))))
            ->latest('donated_at')
            ->paginate(20)
            ->withQueryString();

        return view('staff.donations.index', [
            'donations' => $donations,
            'statusOptions' => DonationStatus::options(),
            'typeOptions' => DonationType::options(),
        ]);
    }

    /**
     * The form, for a confirmed appointment (?appointment=) or a walk-in
     * donor (?donor=). Without either it shows a donor search.
     */
    public function create(Request $request, EligibilityService $eligibility): View
    {
        $this->authorize('create', Donation::class);

        $appointment = $request->filled('appointment')
            ? Appointment::with(['donor.user', 'donor.bloodType'])->findOrFail($request->integer('appointment'))
            : null;

        $donor = $appointment?->donor ?? ($request->filled('donor')
            ? Donor::with(['user', 'bloodType'])->findOrFail($request->integer('donor'))
            : null);

        $search = $request->query('search');
        $results = $donor === null && filled($search)
            ? Donor::with('user')
                ->where(fn ($query) => $query
                    ->where('donor_code', 'like', "%$search%")
                    ->orWhere('national_id', 'like', "%$search%")
                    ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$search%")))
                ->orderBy('donor_code')
                ->limit(10)
                ->get()
            : collect();

        return view('staff.donations.create', [
            'appointment' => $appointment,
            'appointmentUsable' => $appointment?->status === AppointmentStatus::Confirmed,
            'donor' => $donor,
            'eligibility' => $donor ? $eligibility->check($donor) : null,
            'results' => $results,
            'typeOptions' => DonationType::options(),
        ]);
    }

    public function store(RecordDonationRequest $request, DonationService $donations): RedirectResponse
    {
        $donor = Donor::findOrFail($request->validated('donor_id'));
        $appointmentId = $request->validated('appointment_id');
        $appointment = $appointmentId ? Appointment::findOrFail($appointmentId) : null;

        try {
            $donation = $donations->record($donor, $request->validated(), $request->user(), $appointment);
        } catch (DonationRefusedException $refused) {
            return back()->withInput()->with('refusal', [
                'reasons' => $refused->reasons,
                'deferred' => $refused->deferred,
            ]);
        }

        return redirect()->route('donations.show', $donation)
            ->with('success', __('donations.recorded', ['code' => $donor->donor_code]));
    }

    public function show(Donation $donation): View
    {
        $this->authorize('view', $donation);

        $donation->load([
            'donor.user', 'donor.bloodType', 'technician', 'appointment.bloodDrive',
            'screening.bloodType', 'screening.tester', 'bloodUnits.bloodType',
        ]);

        return view('staff.donations.show', ['donation' => $donation]);
    }
}
