<?php

namespace App\Http\Resources;

use App\Enums\ComponentGroup;
use App\Models\BloodType;
use BackedEnum;
use Illuminate\Http\Request;

/**
 * @mixin BloodType
 */
class BloodTypeResource extends ApiResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'abo_group' => $this->abo_group,
            'rh_factor' => $this->rh_factor,
            'can_donate_to' => $this->whenLoaded('canDonateTo', fn () => $this->codesByGroup($this->canDonateTo)),
            'can_receive_from' => $this->whenLoaded('canReceiveFrom', fn () => $this->codesByGroup($this->canReceiveFrom)),
        ];
    }

    /**
     * Compatible codes per component group, e.g. {"red_cells": ["A+", "AB+"], "plasma": [...]}.
     *
     * @param  iterable<BloodType>  $types
     * @return array<string, list<string>>
     */
    private function codesByGroup(iterable $types): array
    {
        $groups = [];
        foreach (ComponentGroup::cases() as $group) {
            $groups[$group->value] = [];
        }

        foreach ($types as $type) {
            $group = $type->pivot->component_group;
            $groups[$group instanceof BackedEnum ? $group->value : $group][] = $type->code;
        }

        return $groups;
    }
}
