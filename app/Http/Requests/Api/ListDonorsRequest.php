<?php

namespace App\Http\Requests\Api;

use App\Models\BloodType;
use App\Models\Donor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of GET /api/v1/donors: blood_type (code such as "A+", or
 * "unknown"), city, eligible (true/false) and search.
 */
class ListDonorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Donor::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'blood_type' => ['nullable', Rule::in([...BloodType::CODES, 'unknown'])],
            'city' => ['nullable', 'string', 'max:100'],
            'eligible' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
