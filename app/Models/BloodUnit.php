<?php

namespace App\Models;

use App\Enums\BloodComponent;
use App\Enums\BloodUnitStatus;
use Database\Factories\BloodUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One bag of blood (or of a component) made from an approved donation.
 */
#[Fillable([
    'unit_number', 'donation_id', 'blood_type_id', 'component', 'volume_ml', 'collected_at', 'expires_at',
    'status', 'storage_location', 'blood_request_id', 'issued_at', 'discarded_at', 'discard_reason',
])]
class BloodUnit extends Model
{
    /** @use HasFactory<BloodUnitFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'component' => BloodComponent::class,
            'status' => BloodUnitStatus::class,
            'volume_ml' => 'integer',
            'collected_at' => 'datetime',
            'expires_at' => 'datetime',
            'issued_at' => 'datetime',
            'discarded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Donation, $this>
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    /**
     * @return BelongsTo<BloodType, $this>
     */
    public function bloodType(): BelongsTo
    {
        return $this->belongsTo(BloodType::class);
    }

    /**
     * The request this unit was issued to.
     *
     * @return BelongsTo<BloodRequest, $this>
     */
    public function bloodRequest(): BelongsTo
    {
        return $this->belongsTo(BloodRequest::class);
    }

    /**
     * Units that can still be issued: available and not past expiry.
     *
     * @param  Builder<BloodUnit>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query->where('status', BloodUnitStatus::Available)
            ->where('expires_at', '>', now());
    }

    /**
     * Available units that expire within the next number of days.
     *
     * @param  Builder<BloodUnit>  $query
     */
    public function scopeExpiringWithin(Builder $query, int $days): void
    {
        $query->available()->where('expires_at', '<=', now()->addDays($days));
    }

    /**
     * Next free unit number for a year, e.g. BU-2026-000123.
     */
    public static function nextUnitNumber(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $last = static::where('unit_number', 'like', "BU-$year-%")->max('unit_number');
        $number = $last ? (int) substr($last, 8) + 1 : 1;

        return sprintf('BU-%d-%06d', $year, $number);
    }
}
