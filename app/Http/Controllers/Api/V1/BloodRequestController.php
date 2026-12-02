<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BloodRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\BloodRequestRequest;
use App\Http\Requests\Staff\RejectRequestRequest;
use App\Http\Resources\BloodRequestResource;
use App\Http\Resources\BloodUnitResource;
use App\Models\BloodRequest;
use App\Services\BloodRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Hospital blood requests: list, create, show, approve/reject and fulfil,
 * with BloodRequestPolicy and BloodRequestService like the web.
 */
class BloodRequestController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', BloodRequest::class);

        $requests = BloodRequest::query()
            ->with(['hospital', 'bloodType'])
            ->withCount('bloodUnits')
            ->when(BloodRequestStatus::tryFrom((string) $request->query('status')), fn ($query, $status) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return BloodRequestResource::collection($requests);
    }

    public function store(BloodRequestRequest $request, BloodRequestService $requests): JsonResponse
    {
        $bloodRequest = $requests->create($request->validated(), $request->user());

        return (new BloodRequestResource($this->loadDetails($bloodRequest)))->response()->setStatusCode(201);
    }

    public function show(BloodRequest $bloodRequest): BloodRequestResource
    {
        $this->authorize('view', $bloodRequest);

        return new BloodRequestResource($this->loadDetails($bloodRequest));
    }

    public function approve(Request $request, BloodRequest $bloodRequest, BloodRequestService $requests): BloodRequestResource
    {
        $this->authorize('approve', $bloodRequest);

        $requests->approve($bloodRequest, $request->user());

        return new BloodRequestResource($this->loadDetails($bloodRequest->refresh()));
    }

    public function reject(RejectRequestRequest $request, BloodRequest $bloodRequest, BloodRequestService $requests): BloodRequestResource
    {
        $requests->reject($bloodRequest, $request->user(), $request->validated('rejection_reason'));

        return new BloodRequestResource($this->loadDetails($bloodRequest->refresh()));
    }

    /**
     * Issue compatible units now. Returns the units issued by this call and the updated request.
     */
    public function fulfil(Request $request, BloodRequest $bloodRequest, BloodRequestService $requests): JsonResponse
    {
        $this->authorize('fulfil', $bloodRequest);

        $issued = $requests->fulfil($bloodRequest, $request->user());

        return response()->json([
            'message' => trans_choice('blood_requests.issued', $issued->count(), ['count' => $issued->count()]),
            'issued_units' => BloodUnitResource::collection($issued),
            'data' => new BloodRequestResource($this->loadDetails($bloodRequest->refresh())),
        ]);
    }

    private function loadDetails(BloodRequest $bloodRequest): BloodRequest
    {
        return $bloodRequest->load([
            'hospital', 'bloodType', 'requester', 'approver',
            'bloodUnits' => fn ($query) => $query->with('bloodType')->orderBy('unit_number'),
        ]);
    }
}
