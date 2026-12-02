<?php

namespace App\Http\Requests\Api;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Models\BloodType;
use App\Models\BloodUnit;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Filters of GET /api/v1/blood-units: status, blood_type (code),
 * component and expiring_within (days).
 */
class ListBloodUnitsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', BloodUnit::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(BloodUnitStatus::class)],
            'blood_type' => ['nullable', Rule::in(BloodType::CODES)],
            'component' => ['nullable', Rule::enum(BloodComponent::class)],
            'expiring_within' => ['nullable', 'integer', 'between:1,365'],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ];
    }
}
