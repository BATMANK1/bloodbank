<?php

namespace App\Http\Controllers\Staff;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\RequestUrgency;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\BloodRequestRequest;
use App\Http\Requests\Staff\RejectRequestRequest;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\Hospital;
use App\Services\BloodRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Hospital blood requests: list, create, detail, approve/reject, cancel,
 * fulfil (with a preview first) and the printable issue slip.
 */
class BloodRequestController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BloodRequest::class);

        $requests = BloodRequest::query()
            ->with(['hospital', 'bloodType'])
            ->withCount('bloodUnits')
            ->when(BloodRequestStatus::tryFrom((string) $request->query('status')), fn ($query, $status) => $query->where('status', $status))
            ->when(RequestUrgency::tryFrom((string) $request->query('urgency')), fn ($query, $urgency) => $query->where('urgency', $urgency))
            ->when($request->filled('hospital'), fn ($query) => $query->where('hospital_id', $request->integer('hospital')))
            ->when($request->filled('blood_type'), fn ($query) => $query->where('blood_type_id', $request->integer('blood_type')))
            ->orderByRaw("CASE WHEN status IN ('pending', 'approved', 'partially_fulfilled') THEN 0 ELSE 1 END")
            ->orderByRaw("CASE urgency WHEN 'emergency' THEN 0 WHEN 'urgent' THEN 1 ELSE 2 END")
            ->orderBy('needed_by')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('staff.requests.index', [
            'requests' => $requests,
            'statusOptions' => BloodRequestStatus::options(),
            'urgencyOptions' => RequestUrgency::options(),
            'hospitals' => Hospital::withTrashed()->orderBy('name')->pluck('name', 'id'),
            'bloodTypes' => BloodType::orderBy('id')->pluck('code', 'id'),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', BloodRequest::class);

        return view('staff.requests.create', [
            'hospitals' => Hospital::active()->orderBy('name')->pluck('name', 'id'),
            'bloodTypes' => BloodType::orderBy('id')->pluck('code', 'id'),
            'componentOptions' => BloodComponent::options(),
            'urgencyOptions' => RequestUrgency::options(),
        ]);
    }

    public function store(BloodRequestRequest $request, BloodRequestService $requests): RedirectResponse
    {
        $bloodRequest = $requests->create($request->validated(), $request->user());

        return redirect()->route('blood-requests.show', $bloodRequest)
            ->with('success', __('blood_requests.created', ['code' => $bloodRequest->request_code]));
    }

    public function show(BloodRequest $bloodRequest): View
    {
        $this->authorize('view', $bloodRequest);

        $bloodRequest->load(['hospital', 'bloodType', 'requester', 'approver', 'bloodUnits' => fn ($query) => $query->with('bloodType')->orderBy('issued_at')]);

        $issued = $bloodRequest->bloodUnits->count();

        return view('staff.requests.show', [
            'bloodRequest' => $bloodRequest,
            'issued' => $issued,
            'percent' => min(100, (int) round($issued * 100 / max(1, $bloodRequest->units_requested))),
        ]);
    }

    public function approve(Request $request, BloodRequest $bloodRequest, BloodRequestService $requests): RedirectResponse
    {
        $this->authorize('approve', $bloodRequest);

        return $this->run(fn () => $requests->approve($bloodRequest, $request->user()), $bloodRequest, 'blood_requests.approved');
    }

    public function reject(RejectRequestRequest $request, BloodRequest $bloodRequest, BloodRequestService $requests): RedirectResponse
    {
        return $this->run(fn () => $requests->reject($bloodRequest, $request->user(), $request->validated('rejection_reason')), $bloodRequest, 'blood_requests.rejected');
    }

    public function cancel(BloodRequest $bloodRequest, BloodRequestService $requests): RedirectResponse
    {
        $this->authorize('cancel', $bloodRequest);

        return $this->run(fn () => $requests->cancel($bloodRequest), $bloodRequest, 'blood_requests.cancelled');
    }

    /**
     * Show which units would be issued and ask to confirm.
     */
    public function preview(BloodRequest $bloodRequest, BloodRequestService $requests): View
    {
        $this->authorize('fulfil', $bloodRequest);

        $bloodRequest->load(['hospital', 'bloodType']);

        return view('staff.requests.fulfil', [
            'bloodRequest' => $bloodRequest,
            'units' => $requests->preview($bloodRequest),
            'remaining' => $requests->remainingUnits($bloodRequest),
        ]);
    }

    public function fulfil(Request $request, BloodRequest $bloodRequest, BloodRequestService $requests): RedirectResponse
    {
        $this->authorize('fulfil', $bloodRequest);

        try {
            $issued = $requests->fulfil($bloodRequest, $request->user())->count();
        } catch (ValidationException $exception) {
            return redirect()->route('blood-requests.show', $bloodRequest)->with('error', $exception->getMessage());
        }

        return redirect()->route('blood-requests.show', $bloodRequest)
            ->with('success', trans_choice('blood_requests.issued', $issued, ['count' => $issued]));
    }

    /**
     * Printable list of the units handed to the hospital.
     */
    public function slip(BloodRequest $bloodRequest): View
    {
        $this->authorize('view', $bloodRequest);

        $bloodRequest->load(['hospital', 'bloodType', 'requester', 'approver', 'bloodUnits' => fn ($query) => $query->with('bloodType')->orderBy('unit_number')]);

        return view('staff.requests.slip', ['bloodRequest' => $bloodRequest]);
    }

    /**
     * Run a service action and come back to the request with a message.
     */
    private function run(callable $action, BloodRequest $bloodRequest, string $successKey): RedirectResponse
    {
        try {
            $action();
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('blood-requests.show', $bloodRequest)
            ->with('success', __($successKey, ['code' => $bloodRequest->request_code]));
    }
}
