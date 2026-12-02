<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\DonationStatus;
use App\Exceptions\DonationRefusedException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\RecordDonationRequest;
use App\Http\Requests\Staff\ScreeningRequest;
use App\Http\Resources\DonationResource;
use App\Models\Appointment;
use App\Models\Donation;
use App\Models\Donor;
use App\Services\DonationService;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Staff donations: list (donations.view-all), record (donations.record)
 * and lab screening (screenings.record), through the same services as the web.
 */
class DonationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Donation::class);

        $donations = Donation::query()
            ->with(['donor' => fn ($query) => $query->withTrashed()->with(['user', 'bloodType']), 'screening'])
            ->when(DonationStatus::tryFrom((string) $request->query('status')), fn ($query, $status) => $query->where('status', $status))
            ->latest('donated_at')
            ->paginate(20)
            ->withQueryString();

        return DonationResource::collection($donations);
    }

    /**
     * A refused donation (low hemoglobin, not eligible today) is not stored
     * and comes back as a 422 with the reasons under "donor".
     */
    public function store(RecordDonationRequest $request, DonationService $donations): JsonResponse
    {
        $donor = Donor::findOrFail($request->validated('donor_id'));
        $appointmentId = $request->validated('appointment_id');

        try {
            $donation = $donations->record($donor, $request->validated(), $request->user(), $appointmentId ? Appointment::findOrFail($appointmentId) : null);
        } catch (DonationRefusedException $refused) {
            return response()->json([
                'message' => __('api.errors.donation_refused'),
                'errors' => ['donor' => $refused->reasons],
                'deferred' => $refused->deferred,
            ], 422);
        }

        return (new DonationResource($donation->load(['donor.user', 'donor.bloodType', 'technician'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Enter screening results; units are created when it passes (InventoryService).
     */
    public function screen(ScreeningRequest $request, Donation $donation, InventoryService $inventory): JsonResponse
    {
        $inventory->recordScreening($donation, $request->validated(), $request->user());

        $donation->refresh()->load(['donor.user', 'donor.bloodType', 'technician', 'screening.bloodType', 'screening.tester', 'bloodUnits.bloodType']);

        return (new DonationResource($donation))->response()->setStatusCode(201);
    }
}
