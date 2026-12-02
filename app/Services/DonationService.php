<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Exceptions\DonationRefusedException;
use App\Models\Appointment;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Recording a donation at the blood bank (SPEC §5): eligibility on the day,
 * the hemoglobin rule, and completing the appointment.
 */
class DonationService
{
    public function __construct(private EligibilityService $eligibility) {}

    /**
     * Record a donation, from a confirmed appointment or as a walk-in.
     *
     * The weight measured today is used for the weight rule and saved on the
     * donor profile. Low hemoglobin refuses the donation and defers the donor
     * for the configured number of days.
     *
     * @param  array{donation_type: string, volume_ml?: int|string|null, hemoglobin: float|string, systolic: int|string, diastolic: int|string, pulse: int|string, temperature: float|string, weight_kg: float|string, notes?: string|null}  $data
     *
     * @throws DonationRefusedException when the donor may not donate now.
     * @throws ValidationException when the appointment can't be used.
     */
    public function record(Donor $donor, array $data, User $technician, ?Appointment $appointment = null): Donation
    {
        if ($appointment !== null) {
            $this->ensureAppointmentUsable($donor, $appointment);
        }

        $donor->weight_kg = $data['weight_kg'];
        $result = $this->eligibility->check($donor, now());
        $hemoglobinProblem = $this->eligibility->hemoglobinProblem($donor, (float) $data['hemoglobin']);

        if ($hemoglobinProblem !== null) {
            $deferDays = (int) config('bloodbank.deferral_days.low_hemoglobin');
            $donor->update([
                'weight_kg' => $data['weight_kg'],
                'deferred_until' => now()->addDays($deferDays)->toDateString(),
                'deferral_reason' => __('donations.deferral_low_hemoglobin'),
            ]);

            throw new DonationRefusedException([...$result->reasons, $hemoglobinProblem], deferred: true);
        }

        if (! $result->eligible) {
            throw new DonationRefusedException($result->reasons);
        }

        $type = DonationType::from($data['donation_type']);

        return DB::transaction(function () use ($donor, $data, $technician, $appointment, $type): Donation {
            $donor->save();

            $donation = $donor->donations()->create([
                'appointment_id' => $appointment?->id,
                'technician_id' => $technician->id,
                'donated_at' => now(),
                'donation_type' => $type,
                'volume_ml' => filled($data['volume_ml'] ?? null) ? (int) $data['volume_ml'] : $type->defaultVolume(),
                'hemoglobin' => $data['hemoglobin'],
                'systolic' => $data['systolic'],
                'diastolic' => $data['diastolic'],
                'pulse' => $data['pulse'],
                'temperature' => $data['temperature'],
                'weight_kg' => $data['weight_kg'],
                'status' => DonationStatus::Collected,
                'notes' => $data['notes'] ?? null,
            ]);

            $appointment?->update(['status' => AppointmentStatus::Completed, 'handled_by' => $technician->id]);

            return $donation;
        });
    }

    /**
     * The appointment must belong to the donor, be confirmed and have no donation yet.
     *
     * @throws ValidationException
     */
    private function ensureAppointmentUsable(Donor $donor, Appointment $appointment): void
    {
        if ($appointment->donor_id !== $donor->id
            || $appointment->status !== AppointmentStatus::Confirmed
            || $appointment->donation()->exists()) {
            throw ValidationException::withMessages(['appointment_id' => __('donations.errors.appointment_not_usable')]);
        }
    }
}
