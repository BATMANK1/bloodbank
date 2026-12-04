<?php

namespace App\Http\Resources;

use App\Models\Appointment;
use Illuminate\Http\Request;

/**
 * @mixin Appointment
 */
class AppointmentResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'scheduled_at' => $this->dateTime($this->scheduled_at),
            'status' => $this->enum($this->status),
            'place' => $this->when($this->relationLoaded('bloodDrive'), fn () => $this->bloodDrive?->title ?? __('appointments.main_centre')),
            'blood_drive' => new BloodDriveResource($this->whenLoaded('bloodDrive')),
            'donor' => new DonorResource($this->whenLoaded('donor')),
            'notes' => $this->notes,
            'has_donation' => $this->whenLoaded('donation', fn () => $this->donation !== null),
            'created_at' => $this->dateTime($this->created_at),
        ];
    }
}
