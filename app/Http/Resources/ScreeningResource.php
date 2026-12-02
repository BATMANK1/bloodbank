<?php

namespace App\Http\Resources;

use App\Models\Screening;
use Illuminate\Http\Request;

/**
 * Lab results. Only sent to staff (DonationResource checks donations.view-all).
 *
 * @mixin Screening
 */
class ScreeningResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $markers = [];
        foreach (Screening::MARKERS as $marker) {
            $markers[$marker] = (bool) $this->{$marker};
        }

        return [
            'id' => $this->id,
            'result' => $this->enum($this->result),
            'blood_type' => $this->whenLoaded('bloodType', fn () => $this->bloodType->code),
            'reactive_markers' => $markers,
            'tested_at' => $this->dateTime($this->tested_at),
            'tested_by' => $this->whenLoaded('tester', fn () => $this->tester->name),
            'notes' => $this->notes,
        ];
    }
}
