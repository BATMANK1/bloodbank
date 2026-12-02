<?php

namespace App\Models;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use Database\Factories\DonationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A collected donation with the donor's vitals at that time.
 */
#[Fillable([
    'donor_id', 'appointment_id', 'technician_id', 'donated_at', 'donation_type', 'volume_ml',
    'hemoglobin', 'systolic', 'diastolic', 'pulse', 'temperature', 'weight_kg', 'status', 'notes',
])]
class Donation extends Model
{
    /** @use HasFactory<DonationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'donated_at' => 'datetime',
            'donation_type' => DonationType::class,
            'status' => DonationStatus::class,
            'volume_ml' => 'integer',
            'hemoglobin' => 'decimal:1',
            'systolic' => 'integer',
            'diastolic' => 'integer',
            'pulse' => 'integer',
            'temperature' => 'decimal:1',
            'weight_kg' => 'decimal:2',
        ];
    }

    /**
     * The donor, also when their profile was soft-deleted (history stays readable).
     *
     * @return BelongsTo<Donor, $this>
     */
    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class)->withTrashed();
    }

    /**
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    /**
     * @return HasOne<Screening, $this>
     */
    public function screening(): HasOne
    {
        return $this->hasOne(Screening::class);
    }

    /**
     * @return HasMany<BloodUnit, $this>
     */
    public function bloodUnits(): HasMany
    {
        return $this->hasMany(BloodUnit::class);
    }
}
