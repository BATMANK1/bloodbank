<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Command;

/**
 * Reminds donors of tomorrow's pending and confirmed appointments (SPEC §12),
 * in the app and in Telegram for linked users. Scheduled daily at 18:00 in
 * routes/console.php.
 */
class AppointmentReminders extends Command
{
    protected $signature = 'bloodbank:appointment-reminders';

    protected $description = 'Remind donors of their appointments tomorrow';

    public function handle(): int
    {
        $tomorrow = today()->addDay();

        $appointments = Appointment::query()
            ->open()
            ->whereDate('scheduled_at', $tomorrow)
            ->with(['bloodDrive', 'donor.user'])
            ->get();

        $sent = 0;
        foreach ($appointments as $appointment) {
            $user = $appointment->donor->user;

            if ($user === null || ! $user->is_active) {
                continue;
            }

            $place = $appointment->bloodDrive?->title ?? __('appointments.main_centre', [], $user->locale);
            $user->notify(new AppointmentReminder($appointment, $place));
            $sent++;
        }

        $this->info(__('notifications.reminders_sent', ['count' => $sent, 'date' => $tomorrow->toDateString()]));

        return self::SUCCESS;
    }
}
