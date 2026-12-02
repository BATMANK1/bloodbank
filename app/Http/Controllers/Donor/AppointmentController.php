<?php

namespace App\Http\Controllers\Donor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donor\BookAppointmentRequest;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\Donor;
use App\Services\AppointmentService;
use App\Services\EligibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "My appointments" (appointments.book-own): list, book and cancel.
 */
class AppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('book', Appointment::class);
        $this->authorize('usePortal', Donor::class);

        $donor = $request->user()->donor()->firstOrFail();

        return view('donor.appointments.index', [
            'appointments' => $donor->appointments()->with('bloodDrive')->latest('scheduled_at')->paginate(10),
            'hasOpenAppointment' => $donor->appointments()->open()->exists(),
        ]);
    }

    public function create(Request $request, AppointmentService $appointments, EligibilityService $eligibility): View
    {
        $this->authorize('book', Appointment::class);
        $this->authorize('usePortal', Donor::class);

        $donor = $request->user()->donor()->firstOrFail();

        $placeOptions = ['' => __('portal.place_main')];
        foreach ($appointments->bookableDrives() as $drive) {
            $placeOptions[$drive->id] = __('portal.drive_option', [
                'title' => $drive->title,
                'city' => $drive->city,
                'start' => $drive->starts_at->format('Y-m-d H:i'),
                'end' => $drive->ends_at->format('Y-m-d H:i'),
                'left' => $drive->capacity - $drive->booked_count,
            ]);
        }

        return view('donor.appointments.create', [
            'placeOptions' => $placeOptions,
            'eligibility' => $eligibility->check($donor),
            'selectedDrive' => $request->integer('drive') ?: null,
        ]);
    }

    public function store(BookAppointmentRequest $request, AppointmentService $appointments): RedirectResponse
    {
        $donor = $request->user()->donor()->firstOrFail();
        $driveId = $request->validated('blood_drive_id');

        $appointments->book(
            $donor,
            CarbonImmutable::parse($request->validated('scheduled_at')),
            $driveId ? BloodDrive::findOrFail($driveId) : null,
            $request->validated('notes'),
        );

        return redirect()->route('my.appointments.index')->with('success', __('portal.appointment_booked'));
    }

    public function cancel(Appointment $appointment, AppointmentService $appointments): RedirectResponse
    {
        $this->authorize('cancelOwn', $appointment);

        try {
            $appointments->cancelByDonor($appointment);
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('my.appointments.index')->with('success', __('portal.appointment_cancelled'));
    }
}
