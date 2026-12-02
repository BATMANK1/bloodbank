<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/v1/appointments/{appointment}/status: confirmed, cancelled or no_show.
 */
class UpdateAppointmentStatusRequest extends FormRequest
{
    /** The statuses staff may set, as in the web buttons. */
    public const STATUSES = ['confirmed', 'cancelled', 'no_show'];

    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('appointment'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(self::STATUSES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['status' => __('appointments.fields.status')];
    }
}
