<?php

namespace App\Http\Resources;

use App\Models\BloodUnit;
use Illuminate\Http\Request;

/**
 * A blood unit. Never includes donor details, only the donation id.
 *
 * @mixin BloodUnit
 */
class BloodUnitResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'unit_number' => $this->unit_number,
            'blood_type' => $this->whenLoaded('bloodType', fn () => $this->bloodType->code),
            'component' => $this->enum($this->component),
            'volume_ml' => $this->volume_ml,
            'collected_at' => $this->dateTime($this->collected_at),
            'expires_at' => $this->dateTime($this->expires_at),
            'status' => $this->enum($this->status),
            'storage_location' => $this->storage_location,
            'donation_id' => $this->donation_id,
            'blood_request_id' => $this->blood_request_id,
            'issued_at' => $this->dateTime($this->issued_at),
            'discard_reason' => $this->discard_reason,
        ];
    }
}
