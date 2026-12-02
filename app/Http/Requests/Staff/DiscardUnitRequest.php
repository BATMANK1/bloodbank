<?php

namespace App\Http\Requests\Staff;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Discard a blood unit: a reason is required.
 */
class DiscardUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('discard', $this->route('blood_unit'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'discard_reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['discard_reason' => __('inventory.fields.discard_reason')];
    }
}
