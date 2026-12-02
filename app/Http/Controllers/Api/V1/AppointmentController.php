<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListAppointmentsRequest;
use App\Http\Requests\Api\UpdateAppointmentStatusRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Staff appointments: list (appointments.view-all) and status changes
 * (appointments.manage) through AppointmentService.
 */
class AppointmentController extends Controller
{
    public function index(ListAppointmentsRequest $request): AnonymousResourceCollection
    {
        $appointments = Appointment::query()
            ->with(['donor' => fn ($query) => $query->withTrashed()->with(['user', 'bloodType']), 'bloodDrive', 'donation'])
            ->when($request->validated('date'), fn ($query, $date) => $query->whereDate('scheduled_at', $date))
            ->when($request->validated('from'), fn ($query, $from) => $query->whereDate('scheduled_at', '>=', $from))
            ->when($request->validated('to'), fn ($query, $to) => $query->whereDate('scheduled_at', '<=', $to))
            ->when(AppointmentStatus::tryFrom((string) $request->validated('status')), fn ($query, $status) => $query->where('status', $status))
            ->orderBy('scheduled_at')
            ->paginate($request->integer('per_page', 20))
            ->withQueryString();

        return AppointmentResource::collection($appointments);
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment, AppointmentService $service): AppointmentResource
    {
        match ($request->validated('status')) {
            'confirmed' => $service->confirm($appointment, $request->user()),
            'cancelled' => $service->cancel($appointment, $request->user()),
            'no_show' => $service->markNoShow($appointment, $request->user()),
        };

        return new AppointmentResource($appointment->refresh()->load(['bloodDrive', 'donor.user']));
    }
}
