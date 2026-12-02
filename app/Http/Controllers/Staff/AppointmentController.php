<?php

namespace App\Http\Controllers\Staff;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Staff appointment list (appointments.view-all) and status changes
 * (appointments.manage).
 */
class AppointmentController extends Controller
{
    /** Periods offered as tabs above the list. */
    public const PERIODS = ['today', 'upcoming', 'past', 'all'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Appointment::class);

        $period = in_array($request->query('period'), self::PERIODS, true) ? $request->query('period') : 'upcoming';
        $status = AppointmentStatus::tryFrom((string) $request->query('status'));
        $date = $request->date('date');
        $search = $request->query('search');

        $appointments = Appointment::query()
            ->with(['donor' => fn ($query) => $query->withTrashed()->with('user'), 'bloodDrive', 'donation'])
            ->when($date !== null, fn ($query) => $query->whereDate('scheduled_at', $date))
            ->when($date === null && $period === 'today', fn ($query) => $query->whereDate('scheduled_at', today()))
            ->when($date === null && $period === 'upcoming', fn ($query) => $query->where('scheduled_at', '>=', today()))
            ->when($date === null && $period === 'past', fn ($query) => $query->where('scheduled_at', '<', today()))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when(filled($search), fn ($query) => $query->whereHas('donor', fn ($donor) => $donor
                ->where('donor_code', 'like', "%$search%")
                ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%$search%"))))
            ->orderBy('scheduled_at', $period === 'past' ? 'desc' : 'asc')
            ->paginate(20)
            ->withQueryString();

        return view('staff.appointments.index', [
            'appointments' => $appointments,
            'period' => $period,
            'statusOptions' => AppointmentStatus::options(),
        ]);
    }

    public function confirm(Request $request, Appointment $appointment, AppointmentService $service): RedirectResponse
    {
        return $this->changeStatus($appointment, fn () => $service->confirm($appointment, $request->user()), 'appointments.confirmed');
    }

    public function cancel(Request $request, Appointment $appointment, AppointmentService $service): RedirectResponse
    {
        return $this->changeStatus($appointment, fn () => $service->cancel($appointment, $request->user()), 'appointments.cancelled');
    }

    public function noShow(Request $request, Appointment $appointment, AppointmentService $service): RedirectResponse
    {
        return $this->changeStatus($appointment, fn () => $service->markNoShow($appointment, $request->user()), 'appointments.marked_no_show');
    }

    /**
     * Authorize, run the service call and come back with a message.
     */
    private function changeStatus(Appointment $appointment, callable $action, string $successKey): RedirectResponse
    {
        $this->authorize('manage', $appointment);

        try {
            $action();
        } catch (ValidationException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', __($successKey));
    }
}
