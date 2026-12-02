<?php

namespace App\Models;

use App\Enums\BloodDriveStatus;
use Database\Factories\BloodDriveFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A blood drive (donation campaign) at a place and time with a capacity.
 */
#[Fillable(['title', 'location', 'city', 'starts_at', 'ends_at', 'capacity', 'description', 'status', 'created_by'])]
class BloodDrive extends Model
{
    /** @use HasFactory<BloodDriveFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
            'status' => BloodDriveStatus::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Planned or active drives that haven't ended yet.
     *
     * @param  Builder<BloodDrive>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereIn('status', [BloodDriveStatus::Planned, BloodDriveStatus::Active])
            ->where('ends_at', '>=', now());
    }
}
