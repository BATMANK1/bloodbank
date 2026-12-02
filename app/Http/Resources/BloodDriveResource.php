<?php

namespace App\Http\Resources;

use App\Models\BloodDrive;
use Illuminate\Http\Request;

/**
 * @mixin BloodDrive
 */
class BloodDriveResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'location' => $this->location,
            'city' => $this->city,
            'starts_at' => $this->dateTime($this->starts_at),
            'ends_at' => $this->dateTime($this->ends_at),
            'capacity' => $this->capacity,
            'booked' => $this->whenHas('booked_count'),
            'places_left' => $this->whenHas('booked_count', fn () => max(0, $this->capacity - $this->booked_count)),
            'status' => $this->enum($this->status),
            'description' => $this->description,
        ];
    }
}
