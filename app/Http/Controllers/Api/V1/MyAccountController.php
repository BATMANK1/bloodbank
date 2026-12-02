<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Donor\BookAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Http\Resources\DonationResource;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\Donation;
use App\Models\Donor;
use App\Services\AppointmentService;
use App\Services\EligibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The donor's own data (/me/...). It never takes a donor id: the donor is
 * always the logged-in user's profile, so nobody can read another donor's data.
 */
class MyAccountController extends Controller
{
    public function eligibility(Request $request, EligibilityService $eligibility): JsonResponse
    {
        $this->authorize('usePortal', Donor::class);

        $donor = $request->user()->donor()->firstOrFail();

        return response()->json(['data' => [
            'donor_code' => $donor->donor_code,
            ...$eligibility->check($donor)->toArray(),
        ]]);
    }

    public function donations(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewOwn', Donation::class);

        return DonationResource::collection(
            $request->user()->donor()->firstOrFail()->donations()->latest('donated_at')->paginate(20),
        );
    }

    public function appointments(Request $request): AnonymousResourceCollection
    {
        $this->authorize('book', Appointment::class);
        $this->authorize('usePortal', Donor::class);

        return AppointmentResource::collection(
            $request->user()->donor()->firstOrFail()
                ->appointments()
                ->with('bloodDrive')
                ->latest('scheduled_at')
                ->paginate(20),
        );
    }

    public function book(BookAppointmentRequest $request, AppointmentService $appointments): JsonResponse
    {
        $driveId = $request->validated('blood_drive_id');

        $appointment = $appointments->book(
            $request->user()->donor()->firstOrFail(),
            CarbonImmutable::parse($request->validated('scheduled_at')),
            $driveId ? BloodDrive::findOrFail($driveId) : null,
            $request->validated('notes'),
        );

        return (new AppointmentResource($appointment->load('bloodDrive')))->response()->setStatusCode(201);
    }

    public function cancel(Appointment $appointment, AppointmentService $appointments): AppointmentResource
    {
        $this->authorize('cancelOwn', $appointment);

        $appointments->cancelByDonor($appointment);

        return (new AppointmentResource($appointment->load('bloodDrive')))
            ->additional(['message' => __('api.appointment_cancelled')]);
    }
}
