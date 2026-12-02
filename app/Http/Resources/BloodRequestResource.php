<?php

namespace App\Http\Resources;

use App\Models\BloodRequest;
use Illuminate\Http\Request;

/**
 * A hospital blood request. units_issued needs withCount('bloodUnits') or the
 * loaded bloodUnits relation.
 *
 * @mixin BloodRequest
 */
class BloodRequestResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $issued = $this->relationLoaded('bloodUnits') ? $this->bloodUnits->count() : $this->blood_units_count;

        return [
            'id' => $this->id,
            'request_code' => $this->request_code,
            'hospital' => new HospitalResource($this->whenLoaded('hospital')),
            'blood_type' => $this->whenLoaded('bloodType', fn () => $this->bloodType->code),
            'component' => $this->enum($this->component),
            'units_requested' => $this->units_requested,
            'units_issued' => $this->when($issued !== null, fn () => (int) $issued),
            'urgency' => $this->enum($this->urgency),
            'status' => $this->enum($this->status),
            'patient_reference' => $this->patient_reference,
            'needed_by' => $this->date($this->needed_by),
            'requested_by' => $this->whenLoaded('requester', fn () => $this->requester?->name),
            'approved_by' => $this->whenLoaded('approver', fn () => $this->approver?->name),
            'approved_at' => $this->dateTime($this->approved_at),
            'fulfilled_at' => $this->dateTime($this->fulfilled_at),
            'rejection_reason' => $this->rejection_reason,
            'notes' => $this->notes,
            'units' => BloodUnitResource::collection($this->whenLoaded('bloodUnits')),
            'created_at' => $this->dateTime($this->created_at),
        ];
    }
}
