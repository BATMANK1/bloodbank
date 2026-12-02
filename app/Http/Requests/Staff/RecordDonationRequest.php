<?php

namespace App\Http\Requests\Staff;

use App\Enums\DonationType;
use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Vitals and donation type entered when a donor gives blood. The
 * eligibility rules are checked by DonationService::record().
 */
class RecordDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Donation::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'donor_id' => ['required', 'integer', Rule::exists('donors', 'id')->whereNull('deleted_at')],
            'appointment_id' => ['nullable', 'integer', Rule::exists('appointments', 'id')],
            'donation_type' => ['required', Rule::enum(DonationType::class)],
            'volume_ml' => ['nullable', 'integer', 'between:50,700'],
            'hemoglobin' => ['required', 'numeric', 'between:5,25'],
            'systolic' => ['required', 'integer', 'between:70,220'],
            'diastolic' => ['required', 'integer', 'between:40,140'],
            'pulse' => ['required', 'integer', 'between:30,200'],
            'temperature' => ['required', 'numeric', 'between:34,42'],
            'weight_kg' => ['required', 'numeric', 'between:30,300'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return __('donations.fields');
    }
}
