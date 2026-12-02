<?php

namespace App\Http\Requests\Donor;

use App\Models\Appointment;
use App\Models\Donor;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * The shape of a booking. The business rules (eligible on that date, no
 * other open appointment, drive active and not full) are checked by
 * AppointmentService::book().
 */
class BookAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('book', Appointment::class)
            && $this->user()->can('usePortal', Donor::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'scheduled_at' => ['required', 'date', 'after:now'],
            'blood_drive_id' => ['nullable', 'integer', Rule::exists('blood_drives', 'id')],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'scheduled_at.after' => __('appointments.errors.past_date'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scheduled_at' => __('appointments.fields.scheduled_at'),
            'blood_drive_id' => __('appointments.fields.place'),
            'notes' => __('appointments.fields.notes'),
        ];
    }
}
