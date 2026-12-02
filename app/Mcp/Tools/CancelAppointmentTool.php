<?php

namespace App\Mcp\Tools;

use App\Models\Appointment;
use App\Models\Donor;
use App\Models\User;
use App\Services\AppointmentService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('cancel-appointment')]
#[Description('Cancel one of the logged-in donor\'s own pending or confirmed future appointments, by id (see my-appointments).')]
class CancelAppointmentTool extends BloodBankTool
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
            'appointment_id' => $schema->integer()->description('The appointment id from my-appointments.')->required(),
        ];
    }

    public function handle(Request $request, AppointmentService $appointments): ResponseFactory
    {
        $user = $this->authorizedUser($request);
        $input = $request->validate(['appointment_id' => ['required', 'integer']]);

        $appointment = Appointment::find($input['appointment_id']);

        // AppointmentPolicy::cancelOwn: only the donor's own appointment, even with a guessed id.
        if ($appointment === null || ! $user->can('cancelOwn', $appointment)) {
            throw new AuthorizationException('You have no appointment with that id.');
        }

        $appointments->cancelByDonor($appointment);

        return $this->reply(
            "Cancelled appointment #{$appointment->id} on {$appointment->scheduled_at->format('Y-m-d H:i')}.",
            ['id' => $appointment->id, 'status' => $appointment->status->value],
        );
    }
}
