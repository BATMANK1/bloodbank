<?php

namespace App\Notifications;

use App\Models\Appointment;

/**
 * To the donor: staff cancelled their appointment (or its blood drive was cancelled).
 */
class AppointmentCancelled extends BloodBankNotification
{
    public function __construct(public Appointment $appointment) {}

    protected function messageKey(): string
    {
        return 'notifications.appointment_cancelled';
    }

    protected function messageParams(): array
    {
        return ['date' => $this->appointment->scheduled_at->format('Y-m-d H:i')];
    }

    protected function url(): ?string
    {
        return route('my.appointments.index');
    }

    protected function icon(): string
    {
        return 'calendar-x';
    }
}
