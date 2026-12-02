<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ListBloodUnitsRequest;
use App\Http\Resources\BloodUnitResource;
use App\Models\BloodUnit;
use App\Services\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Stock summary and the blood units list (inventory.view).
 */
class InventoryController extends Controller
{
    /**
     * Available units per blood type × component, from InventoryService (same as the web page).
     */
    public function summary(InventoryService $inventory): JsonResponse
    {
        $this->authorize('viewAny', BloodUnit::class);

        $rows = $inventory->stockSummary()->map(fn (array $row): array => [
            'blood_type' => $row['blood_type']->code,
            'components' => collect($row['counts'])->map(fn (array $cell, string $component): array => [
                'component' => ['value' => $component, 'label' => BloodComponent::from($component)->label()],
                'available' => $cell['count'],
                'low' => $cell['low'],
            ])->values(),
        ]);

        return response()->json([
            'data' => $rows,
            'meta' => ['low_stock_threshold' => (int) config('bloodbank.low_stock_threshold')],
        ]);
    }

    public function units(ListBloodUnitsRequest $request): AnonymousResourceCollection
    {
        $units = BloodUnit::query()
            ->with('bloodType')
            ->when(BloodUnitStatus::tryFrom((string) $request->validated('status')), fn ($query, $status) => $query->where('status', $status))
            ->when($request->validated('blood_type'), fn ($query, $code) => $query->whereRelation('bloodType', 'code', $code))
            ->when(BloodComponent::tryFrom((string) $request->validated('component')), fn ($query, $component) => $query->where('component', $component))
            ->when($request->validated('expiring_within'), fn ($query, $days) => $query->expiringWithin((int) $days))
            ->orderBy('expires_at')
            ->paginate($request->integer('per_page', 25))
            ->withQueryString();

        return BloodUnitResource::collection($units);
    }
}
