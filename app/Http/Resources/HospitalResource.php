<?php

namespace App\Http\Resources;

use App\Models\Hospital;
use Illuminate\Http\Request;

/**
 * @mixin Hospital
 */
class HospitalResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'city' => $this->city,
            'phone' => $this->phone,
            'email' => $this->email,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
