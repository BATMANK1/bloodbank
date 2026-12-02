<?php

namespace App\Http\Controllers\Staff;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Staff\DiscardUnitRequest;
use App\Http\Requests\Staff\StorageLocationRequest;
use App\Models\BloodType;
use App\Models\BloodUnit;
use App\Services\InventoryService;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Inventory: units list and detail (inventory.view), discard and storage
 * location (inventory.manage), and the stock summary.
 */
class BloodUnitController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', BloodUnit::class);

        $expiringDays = $request->integer('expiring') ?: null;
        $search = $request->query('search');

        $units = BloodUnit::query()
            ->with('bloodType')
            ->when($request->filled('blood_type'), fn ($query) => $query->where('blood_type_id', $request->integer('blood_type')))
            ->when(BloodComponent::tryFrom((string) $request->query('component')), fn ($query, $component) => $query->where('component', $component))
            ->when(BloodUnitStatus::tryFrom((string) $request->query('status')), fn ($query, $status) => $query->where('status', $status))
            ->when($expiringDays, fn ($query) => $query->expiringWithin($expiringDays))
            ->when(filled($search), fn ($query) => $query->where('unit_number', 'like', "%$search%"))
            ->orderBy('expires_at')
            ->paginate(25)
            ->withQueryString();

        return view('staff.inventory.index', [
            'units' => $units,
            'bloodTypes' => BloodType::orderBy('id')->pluck('code', 'id'),
            'componentOptions' => BloodComponent::options(),
            'statusOptions' => BloodUnitStatus::options(),
            'expiringSoonDays' => (int) config('bloodbank.expiring_soon_days'),
        ]);
    }

    public function stock(InventoryService $inventory): View
    {
        $this->authorize('viewAny', BloodUnit::class);

        return view('staff.inventory.stock', [
            'summary' => $inventory->stockSummary(),
            'components' => BloodComponent::cases(),
            'threshold' => (int) config('bloodbank.low_stock_threshold'),
        ]);
    }

    public function show(BloodUnit $bloodUnit): View
    {
        $this->authorize('view', $bloodUnit);

        $bloodUnit->load(['bloodType', 'donation.donor', 'bloodRequest.hospital']);

        return view('staff.inventory.show', [
            'unit' => $bloodUnit,
            'history' => $this->history($bloodUnit),
        ]);
    }

    public function discard(DiscardUnitRequest $request, BloodUnit $bloodUnit, InventoryService $inventory): RedirectResponse
    {
        $inventory->discard($bloodUnit, $request->validated('discard_reason'));

        return redirect()->route('blood-units.show', $bloodUnit)
            ->with('success', __('inventory.discarded', ['number' => $bloodUnit->unit_number]));
    }

    public function updateStorage(StorageLocationRequest $request, BloodUnit $bloodUnit, InventoryService $inventory): RedirectResponse
    {
        $inventory->updateStorageLocation($bloodUnit, $request->validated('storage_location'));

        return redirect()->route('blood-units.show', $bloodUnit)->with('success', __('inventory.storage_updated'));
    }

    /**
     * Status history built from the unit's dates (there is no separate log table).
     *
     * @return list<array{date: CarbonInterface, label: string}>
     */
    private function history(BloodUnit $unit): array
    {
        $history = [
            ['date' => $unit->collected_at, 'label' => __('inventory.history.collected')],
            ['date' => $unit->created_at, 'label' => __('inventory.history.available')],
        ];

        if ($unit->issued_at) {
            $history[] = ['date' => $unit->issued_at, 'label' => __('inventory.history.issued', ['request' => $unit->bloodRequest?->request_code])];
        }
        if ($unit->discarded_at) {
            $history[] = ['date' => $unit->discarded_at, 'label' => __('inventory.history.discarded', ['reason' => $unit->discard_reason])];
        }
        if ($unit->status === BloodUnitStatus::Expired) {
            $history[] = ['date' => $unit->expires_at, 'label' => __('inventory.history.expired')];
        }

        return $history;
    }
}
