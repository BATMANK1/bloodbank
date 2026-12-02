<?php

namespace App\Http\Requests\Admin;

use App\Enums\BloodDriveStatus;
use App\Models\BloodDrive;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Plan or edit a blood drive. Cancelling has its own action, so "cancelled"
 * is not accepted here, and the capacity can't drop below the places booked.
 */
class BloodDriveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $drive = $this->route('blood_drive');

        return $drive instanceof BloodDrive
            ? $this->user()->can('update', $drive)
            : $this->user()->can('create', BloodDrive::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $drive = $this->route('blood_drive');
        $booked = $drive instanceof BloodDrive
            ? BloodDrive::withBookedCount()->find($drive->id)->booked_count
            : 0;

        return [
            'title' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', Rule::in(config('bloodbank.cities'))],
            'starts_at' => ['required', 'date', ...($drive ? [] : ['after:now'])],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:'.max(1, $booked), 'max:1000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::enum(BloodDriveStatus::class)->except([BloodDriveStatus::Cancelled])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('drives.fields.title'),
            'location' => __('drives.fields.location'),
            'city' => __('drives.fields.city'),
            'starts_at' => __('drives.fields.starts_at'),
            'ends_at' => __('drives.fields.ends_at'),
            'capacity' => __('drives.fields.capacity'),
            'description' => __('drives.fields.description'),
            'status' => __('drives.fields.status'),
        ];
    }
}
