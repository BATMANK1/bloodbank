<?php

namespace App\Http\Controllers\Staff;

use App\Enums\ComponentGroup;
use App\Http\Controllers\Controller;
use App\Models\BloodType;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Read-only page: the 8 blood types and the compatibility matrices.
 */
class BloodTypeController extends Controller
{
    public function index(): View
    {
        $types = BloodType::query()->withCount('donors')->get()
            ->sortBy(fn (BloodType $type) => array_search($type->code, BloodType::CODES, true))
            ->values();

        $pairs = DB::table('blood_type_compatibility')->get(['donor_blood_type_id', 'recipient_blood_type_id', 'component_group']);

        $matrices = [];
        foreach (ComponentGroup::cases() as $group) {
            $matrices[$group->value] = $pairs
                ->where('component_group', $group->value)
                ->map(fn ($pair) => $pair->donor_blood_type_id.'-'.$pair->recipient_blood_type_id)
                ->flip()
                ->all();
        }

        return view('staff.blood-types.index', [
            'types' => $types,
            'matrices' => $matrices,
            'groups' => ComponentGroup::cases(),
        ]);
    }
}
