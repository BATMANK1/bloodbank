<?php

namespace App\Mcp\Tools;

use App\Http\Requests\Donor\BookAppointmentRequest;
use App\Models\BloodDrive;
use App\Models\Donor;
use App\Models\User;
use App\Services\AppointmentService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('book-appointment')]
#[Description('Book a donation appointment for the logged-in donor at a future date and time, at the main centre or at an active blood drive (see list-blood-drives). Fails when the donor will not be eligible then or already has an open appointment.')]
class BookAppointmentTool extends BloodBankTool
{
    protected string $permission = 'appointments.book-own';

    protected function allows(User $user): bool
    {
        return $user->can('appointments.book-own') && $user->can('usePortal', Donor::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'scheduled_at' => $schema->string()->description('Date and time, "YYYY-MM-DD HH:MM", in the future.')->required(),
            'blood_drive_id' => $schema->integer()->description('Optional blood drive id from list-blood-drives; empty = main centre.'),
            'notes' => $schema->string()->description('Optional note for the staff.'),
        ];
    }

    public function handle(Request $request, AppointmentService $appointments): ResponseFactory
    {
        $donor = $this->authorizedUser($request)->donor()->firstOrFail();

        // The same rules as the web booking form.
        $form = new BookAppointmentRequest;
        $input = Validator::make($request->all(), $form->rules(), $form->messages(), $form->attributes())->validate();

        $appointment = $appointments->book(
            $donor,
            CarbonImmutable::parse($input['scheduled_at']),
            ! empty($input['blood_drive_id']) ? BloodDrive::findOrFail($input['blood_drive_id']) : null,
            $input['notes'] ?? null,
        );
        $appointment->load('bloodDrive');

        $place = $appointment->bloodDrive?->title ?? __('appointments.main_centre');

        return $this->reply(
            "Booked appointment #{$appointment->id} on {$appointment->scheduled_at->format('Y-m-d H:i')} at {$place} (status pending; the blood bank will confirm it).",
            [
                'id' => $appointment->id,
                'scheduled_at' => $appointment->scheduled_at->format('Y-m-d H:i'),
                'place' => $place,
                'status' => $appointment->status->value,
            ],
        );
    }
}
