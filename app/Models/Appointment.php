<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A donor's booked visit, at the main centre or at a blood drive.
 */
#[Fillable(['donor_id', 'blood_drive_id', 'scheduled_at', 'status', 'notes', 'handled_by'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'status' => AppointmentStatus::class,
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
     * @return BelongsTo<BloodDrive, $this>
     */
    public function bloodDrive(): BelongsTo
    {
        return $this->belongsTo(BloodDrive::class);
    }

    /**
     * The staff member who last confirmed, cancelled or completed it.
     *
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    /**
     * @return HasOne<Donation, $this>
     */
    public function donation(): HasOne
    {
        return $this->hasOne(Donation::class);
    }

    /**
     * Pending or confirmed appointments.
     *
     * @param  Builder<Appointment>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn('status', AppointmentStatus::open());
    }
}
