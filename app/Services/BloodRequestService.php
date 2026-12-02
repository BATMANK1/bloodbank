<?php

namespace App\Services;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\BloodUnitStatus;
use App\Enums\RequestUrgency;
use App\Models\BloodRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Models\Hospital;
use App\Models\User;
use App\Notifications\EmergencyRequestCreated;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Hospital blood requests (SPEC §5 "Hospital requests"): create, approve,
 * reject, cancel and fulfil.
 */
class BloodRequestService
{
    /**
     * Create a pending request with a new request code. An emergency request
     * notifies every user who can fulfil requests.
     *
     * @param  array{hospital_id: int|string, blood_type_id: int|string, component: string, units_requested: int|string, urgency: string, needed_by: string, patient_reference?: string|null, notes?: string|null}  $data
     */
    public function create(array $data, User $by): BloodRequest
    {
        $request = DB::transaction(fn (): BloodRequest => BloodRequest::create([
            ...$data,
            'request_code' => BloodRequest::nextRequestCode(),
            'status' => BloodRequestStatus::Pending,
            'requested_by' => $by->id,
        ]));

        if ($request->urgency === RequestUrgency::Emergency) {
            Notification::send(
                User::permission('requests.fulfil')->where('is_active', true)->get(),
                new EmergencyRequestCreated(
                    $request,
                    Hospital::withTrashed()->whereKey($request->hospital_id)->value('name'),
                    BloodType::whereKey($request->blood_type_id)->value('code'),
                ),
            );
        }

        return $request;
    }

    /**
     * @throws ValidationException
     */
    public function approve(BloodRequest $request, User $by): void
    {
        $this->ensureStatus($request, [BloodRequestStatus::Pending], 'cannot_approve');

        $request->update([
            'status' => BloodRequestStatus::Approved,
            'approved_by' => $by->id,
            'approved_at' => now(),
        ]);
    }

    /**
     * @throws ValidationException
     */
    public function reject(BloodRequest $request, User $by, string $reason): void
    {
        $this->ensureStatus($request, [BloodRequestStatus::Pending], 'cannot_reject');

        $request->update([
            'status' => BloodRequestStatus::Rejected,
            'approved_by' => $by->id,
            'approved_at' => now(),
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Only pending or approved requests can be cancelled.
     *
     * @throws ValidationException
     */
    public function cancel(BloodRequest $request): void
    {
        $this->ensureStatus($request, [BloodRequestStatus::Pending, BloodRequestStatus::Approved], 'cannot_cancel');

        $request->update(['status' => BloodRequestStatus::Cancelled]);
    }

    /**
     * May this request receive units now? Approved or partly fulfilled
     * requests, and pending emergency requests (auto-approved when fulfilled).
     */
    public function canBeFulfilled(BloodRequest $request): bool
    {
        return in_array($request->status, [BloodRequestStatus::Approved, BloodRequestStatus::PartiallyFulfilled], true)
            || ($request->status === BloodRequestStatus::Pending && $request->urgency === RequestUrgency::Emergency);
    }

    /**
     * How many units are still missing.
     */
    public function remainingUnits(BloodRequest $request): int
    {
        return max(0, $request->units_requested - $request->bloodUnits()->count());
    }

    /**
     * The units fulfil() would issue now, for the preview page. Nothing is locked or changed.
     *
     * @return Collection<int, BloodUnit>
     */
    public function preview(BloodRequest $request): Collection
    {
        return $this->matchingUnits($request)
            ->with('bloodType')
            ->limit($this->remainingUnits($request))
            ->get();
    }

    /**
     * The units that would be chosen for a recipient type, component and
     * quantity, with the same rules as fulfil() but without a request
     * (MCP find-compatible-units). Nothing is locked or changed.
     *
     * @return Collection<int, BloodUnit>
     */
    public function compatibleUnits(BloodType $recipient, BloodComponent $component, int $quantity): Collection
    {
        return $this->unitsFor($recipient, $component)
            ->with('bloodType')
            ->limit($quantity)
            ->get();
    }

    /**
     * Issue compatible units to the request (SPEC §5 "Fulfilment"):
     * available units of the same component whose blood type may be given to
     * the request's type (compatibility table, matching component group),
     * exact type first, then earliest expiry. Runs in a transaction and locks
     * the request and the chosen units, so two people can't issue the same unit.
     *
     * @return Collection<int, BloodUnit> The units issued now (with their blood type).
     *
     * @throws ValidationException when the request can't be fulfilled or no unit matches.
     */
    public function fulfil(BloodRequest $request, User $by): Collection
    {
        return DB::transaction(function () use ($request, $by): Collection {
            $request = BloodRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $this->canBeFulfilled($request)) {
                throw ValidationException::withMessages(['request' => __('blood_requests.errors.cannot_fulfil')]);
            }

            if ($request->status === BloodRequestStatus::Pending) {
                $request->forceFill([
                    'approved_by' => $by->id,
                    'approved_at' => now(),
                    'notes' => trim(($request->notes ? $request->notes."\n" : '').__('blood_requests.auto_approved_note', ['name' => $by->name])),
                ]);
            }

            $units = $this->matchingUnits($request)
                ->limit($this->remainingUnits($request))
                ->lockForUpdate()
                ->get();

            if ($units->isEmpty()) {
                throw ValidationException::withMessages(['request' => __('blood_requests.errors.no_units')]);
            }

            BloodUnit::whereKey($units->modelKeys())->update([
                'status' => BloodUnitStatus::Issued,
                'blood_request_id' => $request->id,
                'issued_at' => now(),
                'updated_at' => now(),
            ]);

            $complete = $this->remainingUnits($request) === 0;
            $request->status = $complete ? BloodRequestStatus::Fulfilled : BloodRequestStatus::PartiallyFulfilled;
            $request->fulfilled_at = $complete ? now() : null;
            $request->save();

            return BloodUnit::with('bloodType')->whereKey($units->modelKeys())->orderBy('unit_number')->get();
        });
    }

    /**
     * Available units that may be issued to the request, best first.
     *
     * @return Builder<BloodUnit>
     */
    private function matchingUnits(BloodRequest $request): Builder
    {
        return $this->unitsFor(BloodType::findOrFail($request->blood_type_id), $request->component);
    }

    /**
     * Available units of a component that may be given to a recipient type:
     * exact type first, then earliest expiry (FIFO).
     *
     * @return Builder<BloodUnit>
     */
    private function unitsFor(BloodType $recipient, BloodComponent $component): Builder
    {
        return BloodUnit::query()
            ->available()
            ->where('component', $component)
            ->whereIn('blood_type_id', $recipient->compatibleDonorTypeIds($component->componentGroup()))
            ->orderByRaw('CASE WHEN blood_type_id = ? THEN 0 ELSE 1 END', [$recipient->id])
            ->orderBy('expires_at')
            ->orderBy('id');
    }

    /**
     * @param  list<BloodRequestStatus>  $allowed
     *
     * @throws ValidationException
     */
    private function ensureStatus(BloodRequest $request, array $allowed, string $errorKey): void
    {
        if (! in_array($request->status, $allowed, true)) {
            throw ValidationException::withMessages(['request' => __('blood_requests.errors.'.$errorKey)]);
        }
    }
}
