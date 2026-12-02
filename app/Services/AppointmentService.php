<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\BloodDriveStatus;
use App\Models\Appointment;
use App\Models\BloodDrive;
use App\Models\Donor;
use App\Models\User;
use App\Notifications\AppointmentCancelled;
use App\Notifications\AppointmentConfirmed;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Booking rules and status changes for appointments (SPEC §5 Appointments).
 * Rule violations are thrown as ValidationException, so the web form shows
 * them under the right field and the API returns 422.
 */
class AppointmentService
{
    public function __construct(private EligibilityService $eligibility) {}

    /**
     * Book an appointment for a donor, at the main centre or at an active blood drive.
     *
     * @throws ValidationException
     */
    public function book(Donor $donor, CarbonInterface $scheduledAt, ?BloodDrive $drive = null, ?string $notes = null): Appointment
    {
        // An API client may send another offset (e.g. "...Z"): store the local Riyadh time.
        $scheduledAt = CarbonImmutable::parse($scheduledAt)->setTimezone(config('app.timezone'));

        if ($scheduledAt->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['scheduled_at' => __('appointments.errors.past_date')]);
        }

        return DB::transaction(function () use ($donor, $scheduledAt, $drive, $notes): Appointment {
            // Lock the donor row so two quick clicks can't create two appointments.
            Donor::whereKey($donor->id)->lockForUpdate()->first();

            if ($donor->appointments()->open()->exists()) {
                throw ValidationException::withMessages(['scheduled_at' => __('appointments.errors.already_booked')]);
            }

            if ($drive !== null) {
                $this->ensureDriveCanTake($drive, $scheduledAt);
            }

            $result = $this->eligibility->check($donor, $scheduledAt);

            if (! $result->eligible) {
                throw ValidationException::withMessages([
                    'scheduled_at' => __('appointments.errors.not_eligible').' '.implode(' ', $result->reasons),
                ]);
            }

            return $donor->appointments()->create([
                'blood_drive_id' => $drive?->id,
                'scheduled_at' => $scheduledAt,
                'status' => AppointmentStatus::Pending,
                'notes' => $notes,
            ]);
        });
    }

    /**
     * A donor cancels their own pending or confirmed future appointment.
     *
     * @throws ValidationException
     */
    public function cancelByDonor(Appointment $appointment): void
    {
        if (! $appointment->status->isOpen() || $appointment->scheduled_at->isPast()) {
            throw ValidationException::withMessages(['appointment' => __('appointments.errors.cannot_cancel')]);
        }

        $appointment->update(['status' => AppointmentStatus::Cancelled]);
    }

    /**
     * Staff confirm a pending appointment.
     *
     * @throws ValidationException
     */
    public function confirm(Appointment $appointment, User $by): void
    {
        $this->ensureStatus($appointment, [AppointmentStatus::Pending], 'cannot_confirm');

        $appointment->update(['status' => AppointmentStatus::Confirmed, 'handled_by' => $by->id]);

        $this->donorUser($appointment)?->notify(new AppointmentConfirmed($appointment));
    }

    /**
     * Staff cancel a pending or confirmed appointment.
     *
     * @throws ValidationException
     */
    public function cancel(Appointment $appointment, User $by): void
    {
        $this->ensureStatus($appointment, AppointmentStatus::open(), 'cannot_cancel');

        $appointment->update(['status' => AppointmentStatus::Cancelled, 'handled_by' => $by->id]);

        $this->donorUser($appointment)?->notify(new AppointmentCancelled($appointment));
    }

    /**
     * Staff mark that the donor did not come. Only once the time has passed.
     *
     * @throws ValidationException
     */
    public function markNoShow(Appointment $appointment, User $by): void
    {
        $this->ensureStatus($appointment, AppointmentStatus::open(), 'cannot_no_show');

        if ($appointment->scheduled_at->isFuture()) {
            throw ValidationException::withMessages(['appointment' => __('appointments.errors.no_show_future')]);
        }

        $appointment->update(['status' => AppointmentStatus::NoShow, 'handled_by' => $by->id]);
    }

    /**
     * Active drives that still have free places, for the booking form.
     *
     * @return Collection<int, BloodDrive>
     */
    public function bookableDrives(): Collection
    {
        return BloodDrive::query()
            ->withBookedCount()
            ->where('status', BloodDriveStatus::Active)
            ->where('ends_at', '>', now())
            ->orderBy('starts_at')
            ->get()
            ->reject(fn (BloodDrive $drive) => $drive->isFull())
            ->values();
    }

    /**
     * The login of the appointment's donor, to send a notification to.
     */
    public function donorUser(Appointment $appointment): ?User
    {
        return User::whereRelation('donor', 'id', $appointment->donor_id)->first();
    }

    /**
     * @throws ValidationException
     */
    private function ensureDriveCanTake(BloodDrive $drive, CarbonImmutable $scheduledAt): void
    {
        // Lock the drive so two donors can't take the last place at the same time.
        $drive = BloodDrive::withBookedCount()->lockForUpdate()->findOrFail($drive->id);

        if ($drive->status !== BloodDriveStatus::Active) {
            throw ValidationException::withMessages(['blood_drive_id' => __('appointments.errors.drive_not_active')]);
        }

        if ($scheduledAt->lessThan($drive->starts_at) || $scheduledAt->greaterThan($drive->ends_at)) {
            throw ValidationException::withMessages(['scheduled_at' => __('appointments.errors.outside_drive', [
                'start' => $drive->starts_at->format('Y-m-d H:i'),
                'end' => $drive->ends_at->format('Y-m-d H:i'),
            ])]);
        }

        if ($drive->isFull()) {
            throw ValidationException::withMessages(['blood_drive_id' => __('appointments.errors.drive_full')]);
        }
    }

    /**
     * @param  list<AppointmentStatus>  $allowed
     *
     * @throws ValidationException
     */
    private function ensureStatus(Appointment $appointment, array $allowed, string $errorKey): void
    {
        if (! in_array($appointment->status, $allowed, true)) {
            throw ValidationException::withMessages(['appointment' => __('appointments.errors.'.$errorKey)]);
        }
    }
}
