<?php

namespace App\Http\Requests\Staff;

use App\Models\Screening;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lab results for one donation: confirmed blood type, the reactive markers
 * and, for whole blood, whether to separate it into components.
 */
class ScreeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('screen', $this->route('donation'));
    }

    protected function prepareForValidation(): void
    {
        $flags = ['separate' => $this->boolean('separate')];
        foreach (Screening::MARKERS as $marker) {
            $flags[$marker] = $this->boolean($marker);
        }

        $this->merge($flags);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'blood_type_id' => ['required', 'integer', Rule::exists('blood_types', 'id')],
            'separate' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];

        foreach (Screening::MARKERS as $marker) {
            $rules[$marker] = ['boolean'];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'blood_type_id' => __('screenings.fields.blood_type'),
            'notes' => __('screenings.fields.notes'),
        ];
    }
}
