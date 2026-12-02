<?php

namespace App\Notifications;

use App\Models\Appointment;

/**
 * To the donor, the evening before: a reminder of tomorrow's appointment
 * (sent by bloodbank:appointment-reminders at 18:00).
 */
class AppointmentReminder extends BloodBankNotification
{
    /**
     * @param  string  $place  The drive title, or "Main centre" in the donor's language.
     */
    public function __construct(public Appointment $appointment, public string $place) {}

    protected function messageKey(): string
    {
        return 'notifications.appointment_reminder';
    }

    protected function messageParams(): array
    {
        return ['date' => $this->appointment->scheduled_at->format('Y-m-d H:i'), 'place' => $this->place];
    }

    protected function url(): ?string
    {
        return route('my.appointments.index');
    }

    protected function icon(): string
    {
        return 'alarm';
    }
}
