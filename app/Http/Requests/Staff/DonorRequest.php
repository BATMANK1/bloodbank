<?php

namespace App\Http\Requests\Staff;

use App\Enums\Gender;
use App\Models\Donor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Staff register a walk-in donor or edit a donor. The same profile rules are
 * used by self-registration (CreateNewUser).
 */
class DonorRequest extends FormRequest
{
    public function authorize(): bool
    {
        $donor = $this->route('donor');

        return $donor instanceof Donor
            ? $this->user()->can('update', $donor)
            : $this->user()->can('create', Donor::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $donor = $this->route('donor');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($donor?->user_id)],
            ...self::profileRules($donor instanceof Donor ? $donor : null),
        ];
    }

    /**
     * Rules for the donor profile fields, shared with self-registration.
     *
     * @return array<string, array<mixed>>
     */
    public static function profileRules(?Donor $ignore = null): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'national_id' => ['required', 'digits:10', Rule::unique('donors', 'national_id')->ignore($ignore?->id)],
            'gender' => ['required', Rule::enum(Gender::class)],
            'date_of_birth' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'weight_kg' => ['required', 'numeric', 'between:30,300'],
            'city' => ['required', 'string', Rule::in(config('bloodbank.cities'))],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return self::fieldNames();
    }

    /**
     * Translated field names for validation messages.
     *
     * @return array<string, string>
     */
    public static function fieldNames(): array
    {
        return [
            'name' => __('donors.fields.name'),
            'email' => __('donors.fields.email'),
            'phone' => __('donors.fields.phone'),
            'national_id' => __('donors.fields.national_id'),
            'gender' => __('donors.fields.gender'),
            'date_of_birth' => __('donors.fields.date_of_birth'),
            'weight_kg' => __('donors.fields.weight_kg'),
            'city' => __('donors.fields.city'),
            'address' => __('donors.fields.address'),
        ];
    }
}
