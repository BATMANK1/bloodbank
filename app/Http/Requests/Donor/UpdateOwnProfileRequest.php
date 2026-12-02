<?php

namespace App\Http\Requests\Donor;

use App\Http\Requests\Staff\DonorRequest;
use App\Models\Donor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The fields a donor may change about themselves: phone, city and address.
 * Identity and medical data (national ID, birth date, gender, weight) are
 * changed by staff only.
 */
class UpdateOwnProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('usePortal', Donor::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = DonorRequest::profileRules();

        return [
            'phone' => $rules['phone'],
            'city' => $rules['city'],
            'address' => $rules['address'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return DonorRequest::fieldNames();
    }
}
