<?php

namespace App\Http\Resources;

use App\Models\Donor;
use App\Services\EligibilityResult;
use Illuminate\Http\Request;

/**
 * A donor profile. Name, e-mail and phone come from the linked user.
 * Call withEligibility() to include an EligibilityService result.
 *
 * @mixin Donor
 */
class DonorResource extends ApiResource
{
    private ?EligibilityResult $eligibility = null;

    public function withEligibility(EligibilityResult $eligibility): static
    {
        $this->eligibility = $eligibility;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'donor_code' => $this->donor_code,
            'name' => $this->whenLoaded('user', fn () => $this->user->name),
            'email' => $this->whenLoaded('user', fn () => $this->user->email),
            'phone' => $this->whenLoaded('user', fn () => $this->user->phone),
            'national_id' => $this->national_id,
            'blood_type' => $this->whenLoaded('bloodType', fn () => $this->bloodType?->code),
            'gender' => $this->enum($this->gender),
            'date_of_birth' => $this->date($this->date_of_birth),
            'weight_kg' => (float) $this->weight_kg,
            'city' => $this->city,
            'address' => $this->address,
            'deferred_until' => $this->date($this->deferred_until),
            'deferral_reason' => $this->deferral_reason,
            'eligibility' => $this->when($this->eligibility !== null, fn () => $this->eligibility->toArray()),
            'created_at' => $this->dateTime($this->created_at),
        ];
    }
}
