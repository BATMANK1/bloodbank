<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListDonorsRequest;
use App\Http\Requests\Staff\DonorRequest;
use App\Http\Resources\DonorResource;
use App\Models\Donor;
use App\Services\DonorService;
use App\Services\EligibilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Staff donor endpoints (donors.view / create / update). Validation and
 * rules are the web's: DonorRequest, DonorPolicy and DonorService.
 */
class DonorController extends Controller
{
    public function index(ListDonorsRequest $request): AnonymousResourceCollection
    {
        $bloodType = $request->validated('blood_type');
        $search = $request->validated('search');
        $eligible = $request->has('eligible') ? $request->boolean('eligible') : null;

        $donors = Donor::query()
            ->with(['user', 'bloodType'])
            ->when($bloodType === 'unknown', fn ($query) => $query->whereNull('blood_type_id'))
            ->when($bloodType && $bloodType !== 'unknown', fn ($query) => $query->whereRelation('bloodType', 'code', $bloodType))
            ->when($request->validated('city'), fn ($query, $city) => $query->where('city', $city))
            ->when($eligible === true, fn ($query) => $query->eligibleOn(now()))
            ->when($eligible === false, fn ($query) => $query->notEligibleOn(now()))
            ->when(filled($search), fn ($query) => $query->where(fn ($q) => $q
                ->where('donor_code', 'like', "%$search%")
                ->orWhere('national_id', 'like', "%$search%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$search%"))))
            ->orderBy('donor_code')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return DonorResource::collection($donors);
    }

    public function store(DonorRequest $request, DonorService $donors): JsonResponse
    {
        $donor = $donors->register($request->validated());

        return (new DonorResource($donor->load(['user', 'bloodType'])))->response()->setStatusCode(201);
    }

    public function show(Donor $donor, EligibilityService $eligibility): DonorResource
    {
        $this->authorize('view', $donor);

        $donor->load(['user', 'bloodType']);

        return (new DonorResource($donor))->withEligibility($eligibility->check($donor));
    }

    public function update(DonorRequest $request, Donor $donor, DonorService $donors): DonorResource
    {
        $donors->update($donor, $request->validated());

        return new DonorResource($donor->refresh()->load(['user', 'bloodType']));
    }
}
