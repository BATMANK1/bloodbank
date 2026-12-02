<?php

namespace App\Http\Resources;

use App\Models\Donation;
use Illuminate\Http\Request;

/**
 * A donation. Vitals, screening results and notes are only sent to staff
 * (donations.view-all). A donor sees date, type, volume and status, plus a
 * short note; a rejected donation only says "please contact the blood bank" (SPEC §5).
 *
 * @mixin Donation
 */
class DonationResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $staff = (bool) $request->user()?->can('donations.view-all');

        return [
            'id' => $this->id,
            'donated_at' => $this->dateTime($this->donated_at),
            'donation_type' => $this->enum($this->donation_type),
            'volume_ml' => $this->volume_ml,
            'status' => $this->enum($this->status),
            'message' => $this->when(! $staff, fn () => __('donations.status_for_donor.'.$this->status->value)),
            $this->mergeWhen($staff, fn () => [
                'donor' => new DonorResource($this->whenLoaded('donor')),
                'appointment_id' => $this->appointment_id,
                'technician' => $this->whenLoaded('technician', fn () => $this->technician->name),
                'vitals' => [
                    'hemoglobin' => (float) $this->hemoglobin,
                    'systolic' => $this->systolic,
                    'diastolic' => $this->diastolic,
                    'pulse' => $this->pulse,
                    'temperature' => (float) $this->temperature,
                    'weight_kg' => (float) $this->weight_kg,
                ],
                'notes' => $this->notes,
                'screening' => new ScreeningResource($this->whenLoaded('screening')),
                'units' => BloodUnitResource::collection($this->whenLoaded('bloodUnits')),
            ]),
        ];
    }
}
