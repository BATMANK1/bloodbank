<?php

namespace App\Http\Requests\Admin;

use App\Models\Hospital;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create or edit a hospital. The code (HSP-001) is generated, not typed.
 */
class HospitalRequest extends FormRequest
{
    public function authorize(): bool
    {
        $hospital = $this->route('hospital');

        return $hospital instanceof Hospital
            ? $this->user()->can('update', $hospital)
            : $this->user()->can('create', Hospital::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', Rule::in(config('bloodbank.cities'))],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * An unticked checkbox is not sent at all, so default it to false.
     */
    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => __('hospitals.fields.name'),
            'city' => __('hospitals.fields.city'),
            'phone' => __('hospitals.fields.phone'),
            'email' => __('hospitals.fields.email'),
            'address' => __('hospitals.fields.address'),
            'is_active' => __('hospitals.fields.is_active'),
        ];
    }
}
