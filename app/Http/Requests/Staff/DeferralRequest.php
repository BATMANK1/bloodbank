<?php

namespace App\Http\Requests\Staff;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Defer a donor until a future date, with a reason staff can read later.
 */
class DeferralRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('defer', $this->route('donor'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'deferred_until' => ['required', 'date', 'after_or_equal:today'],
            'deferral_reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'deferred_until' => __('donors.fields.deferred_until'),
            'deferral_reason' => __('donors.fields.deferral_reason'),
        ];
    }
}
