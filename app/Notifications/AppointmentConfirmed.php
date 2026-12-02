<?php

namespace App\Notifications;

use App\Models\Appointment;

/**
 * To the donor: staff confirmed their appointment.
 */
class AppointmentConfirmed extends BloodBankNotification
{
    public function __construct(public Appointment $appointment) {}

    protected function messageKey(): string
    {
        return 'notifications.appointment_confirmed';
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
        return 'calendar-check';
    }
}
