<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodRequestStatus;
use App\Enums\RequestUrgency;
use Database\Factories\BloodRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A hospital's request for units of one component for one recipient blood type.
 * "Units issued" is counted from blood_units, not stored.
 */
#[Fillable([
    'request_code', 'hospital_id', 'blood_type_id', 'component', 'units_requested', 'urgency', 'status',
    'patient_reference', 'needed_by', 'requested_by', 'approved_by', 'approved_at', 'fulfilled_at',
    'rejection_reason', 'notes',
])]
class BloodRequest extends Model
{
    /** @use HasFactory<BloodRequestFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'component' => BloodComponent::class,
            'urgency' => RequestUrgency::class,
            'status' => BloodRequestStatus::class,
            'units_requested' => 'integer',
            'needed_by' => 'date',
            'approved_at' => 'datetime',
            'fulfilled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Hospital, $this>
     */
    public function hospital(): BelongsTo
    {
        return $this->belongsTo(Hospital::class)->withTrashed();
    }

    /**
     * @return BelongsTo<BloodType, $this>
     */
    public function bloodType(): BelongsTo
    {
        return $this->belongsTo(BloodType::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Units issued to this request.
     *
     * @return HasMany<BloodUnit, $this>
     */
    public function bloodUnits(): HasMany
    {
        return $this->hasMany(BloodUnit::class);
    }

    /**
     * Requests that may still receive units.
     *
     * @param  Builder<BloodRequest>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', BloodRequestStatus::open());
    }

    /**
     * Next free request code for a year, e.g. RQ-2026-00031.
     */
    public static function nextRequestCode(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $last = static::where('request_code', 'like', "RQ-$year-%")->max('request_code');
        $number = $last ? (int) substr($last, 8) + 1 : 1;

        return sprintf('RQ-%d-%05d', $year, $number);
    }
}
