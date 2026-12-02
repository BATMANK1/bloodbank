<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BloodDriveStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BloodDriveRequest;
use App\Models\BloodDrive;
use App\Services\BloodDriveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Blood drives: everyone with drives.view sees them; drives.manage plans,
 * edits and cancels them.
 */
class BloodDriveController extends Controller
{
    private const SORTABLE = ['title', 'city', 'starts_at', 'capacity'];

    public function index(Request $request): View
    {
        $this->authorize('viewAny', BloodDrive::class);

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'starts_at';
        $defaultDirection = $request->has('sort') ? 'asc' : 'desc';
        $direction = $request->query('direction', $defaultDirection) === 'desc' ? 'desc' : 'asc';
        $status = BloodDriveStatus::tryFrom((string) $request->query('status'));

        $drives = BloodDrive::query()
            ->withBookedCount()
            ->search($request->query('search'))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->query('city')))
            ->orderBy($sort, $direction)
            ->paginate(15)
            ->withQueryString();

        return view('admin.drives.index', [
            'drives' => $drives,
            'cities' => config('bloodbank.cities'),
            'statusOptions' => BloodDriveStatus::options(),
        ]);
    }

    public function show(Request $request, BloodDrive $bloodDrive): View
    {
        $this->authorize('view', $bloodDrive);

        $drive = BloodDrive::withBookedCount()->with('creator')->findOrFail($bloodDrive->id);

        $appointments = $request->user()->can('appointments.view-all')
            ? $drive->appointments()->with('donor.user')->orderBy('scheduled_at')->get()
            : collect();

        return view('admin.drives.show', [
            'drive' => $drive,
            'appointments' => $appointments,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', BloodDrive::class);

        return view('admin.drives.create', [
            'drive' => new BloodDrive(['status' => BloodDriveStatus::Planned, 'capacity' => 30]),
            'statusOptions' => $this->editableStatuses(),
        ]);
    }

    public function store(BloodDriveRequest $request): RedirectResponse
    {
        $drive = BloodDrive::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('blood-drives.show', $drive)->with('success', __('drives.created', ['title' => $drive->title]));
    }

    public function edit(BloodDrive $bloodDrive): View
    {
        $this->authorize('update', $bloodDrive);

        return view('admin.drives.edit', [
            'drive' => $bloodDrive,
            'statusOptions' => $this->editableStatuses(),
        ]);
    }

    public function update(BloodDriveRequest $request, BloodDrive $bloodDrive): RedirectResponse
    {
        $bloodDrive->update($request->validated());

        return redirect()->route('blood-drives.show', $bloodDrive)->with('success', __('drives.updated', ['title' => $bloodDrive->title]));
    }

    public function cancel(Request $request, BloodDrive $bloodDrive, BloodDriveService $drives): RedirectResponse
    {
        $this->authorize('cancel', $bloodDrive);

        $cancelledAppointments = $drives->cancel($bloodDrive, $request->user());

        return redirect()->route('blood-drives.show', $bloodDrive)
            ->with('success', __('drives.cancelled', ['title' => $bloodDrive->title, 'count' => $cancelledAppointments]));
    }

    /**
     * @return array<string, string>
     */
    private function editableStatuses(): array
    {
        return collect(BloodDriveStatus::options())->except(BloodDriveStatus::Cancelled->value)->all();
    }
}
