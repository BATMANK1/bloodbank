<?php

namespace App\Models;

use App\Enums\ComponentGroup;
use Database\Factories\BloodTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One of the 8 ABO/Rh blood types. Seeded and read-only in the UI.
 */
#[Fillable(['code', 'abo_group', 'rh_factor'])]
class BloodType extends Model
{
    /** @use HasFactory<BloodTypeFactory> */
    use HasFactory;

    /** The 8 codes in display order. */
    public const CODES = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    public $timestamps = false;

    /**
     * @return HasMany<Donor, $this>
     */
    public function donors(): HasMany
    {
        return $this->hasMany(Donor::class);
    }

    /**
     * @return HasMany<BloodUnit, $this>
     */
    public function bloodUnits(): HasMany
    {
        return $this->hasMany(BloodUnit::class);
    }

    /**
     * @return HasMany<BloodRequest, $this>
     */
    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class);
    }

    /**
     * Recipient types this type can be given to (pivot: component_group).
     *
     * @return BelongsToMany<BloodType, $this>
     */
    public function canDonateTo(): BelongsToMany
    {
        return $this->belongsToMany(BloodType::class, 'blood_type_compatibility', 'donor_blood_type_id', 'recipient_blood_type_id')
            ->withPivot('component_group');
    }

    /**
     * Donor types this type can receive from (pivot: component_group).
     *
     * @return BelongsToMany<BloodType, $this>
     */
    public function canReceiveFrom(): BelongsToMany
    {
        return $this->belongsToMany(BloodType::class, 'blood_type_compatibility', 'recipient_blood_type_id', 'donor_blood_type_id')
            ->withPivot('component_group');
    }

    /**
     * Ids of the donor types this recipient type can receive for a component group.
     *
     * @return list<int>
     */
    public function compatibleDonorTypeIds(ComponentGroup $group): array
    {
        return $this->canReceiveFrom()
            ->wherePivot('component_group', $group->value)
            ->pluck('blood_types.id')
            ->all();
    }
}
