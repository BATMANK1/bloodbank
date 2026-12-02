<?php

namespace App\Mcp\Tools;

use App\Models\Appointment;
use App\Models\Donor;
use App\Models\User;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('my-appointments')]
#[Description('The logged-in donor\'s own appointments, newest first, with id, time, place and status. Use the id with cancel-appointment.')]
#[IsReadOnly]
class MyAppointmentsTool extends BloodBankTool
{
    protected string $permission = 'appointments.book-own';

    protected function allows(User $user): bool
    {
        return $user->can('appointments.book-own') && $user->can('usePortal', Donor::class);
    }

    public function handle(Request $request): ResponseFactory
    {
        $donor = $this->authorizedUser($request)->donor()->firstOrFail();

        $rows = $donor->appointments()->with('bloodDrive')->latest('scheduled_at')->limit(20)->get()
            ->map(fn (Appointment $appointment) => [
                'id' => $appointment->id,
                'scheduled_at' => $appointment->scheduled_at->format('Y-m-d H:i'),
                'place' => $appointment->bloodDrive?->title ?? __('appointments.main_centre'),
                'status' => $appointment->status->value,
            ])->all();

        $text = $rows === []
            ? 'You have no appointments.'
            : collect($rows)->map(fn (array $r) => "#{$r['id']} {$r['scheduled_at']} at {$r['place']} ({$r['status']})")->implode("\n");

        return $this->reply($text, ['appointments' => $rows]);
    }
}
