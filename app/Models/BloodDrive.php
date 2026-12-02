<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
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
     * Adds booked_count: appointments that take a place (SPEC: capacity).
     *
     * @param  Builder<BloodDrive>  $query
     */
    public function scopeWithBookedCount(Builder $query): void
    {
        $query->withCount(['appointments as booked_count' => fn (Builder $q) => $q
            ->whereIn('status', AppointmentStatus::occupyingSlot())]);
    }

    /**
     * Needs withBookedCount() on the query that loaded the drive.
     */
    public function isFull(): bool
    {
        return $this->booked_count >= $this->capacity;
    }

    /**
     * Free places, never below zero. Needs withBookedCount() like isFull().
     */
    public function placesLeft(): int
    {
        return max(0, $this->capacity - $this->booked_count);
    }

    /**
     * Running right now: started, not yet ended, and not cancelled or completed.
     */
    public function isInProgress(): bool
    {
        return in_array($this->status, [BloodDriveStatus::Planned, BloodDriveStatus::Active], true)
            && $this->starts_at->lessThanOrEqualTo(now())
            && $this->ends_at->greaterThan(now());
    }

    /**
     * Search by title, location or city.
     *
     * @param  Builder<BloodDrive>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('title', 'like', "%$term%")
            ->orWhere('location', 'like', "%$term%")
            ->orWhere('city', 'like', "%$term%"));
    }

    /**
     * Planned or active drives that haven't ended yet.
     *
     * @param  Builder<BloodDrive>  $query
     */
    public function scopeUpcoming(Builder $query): void
    {
        $query->whereIn('status', [BloodDriveStatus::Planned, BloodDriveStatus::Active])
            ->where('ends_at', '>', now());
    }
}
