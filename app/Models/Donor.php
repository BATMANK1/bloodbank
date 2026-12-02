<?php

namespace App\Models;

use App\Enums\DonationStatus;
use App\Enums\DonationType;
use App\Enums\Gender;
use Carbon\CarbonInterface;
use Database\Factories\DonorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A donor profile (1:1 with a user). Name, email and phone live on the user.
 */
#[Fillable([
    'user_id', 'donor_code', 'national_id', 'blood_type_id', 'gender', 'date_of_birth',
    'weight_kg', 'city', 'address', 'deferred_until', 'deferral_reason',
])]
class Donor extends Model
{
    /** @use HasFactory<DonorFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'date_of_birth' => 'date',
            'weight_kg' => 'decimal:2',
            'deferred_until' => 'date',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<BloodType, $this>
     */
    public function bloodType(): BelongsTo
    {
        return $this->belongsTo(BloodType::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<Donation, $this>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * The latest donation that counts for the interval rule (collected or approved).
     *
     * @return HasOne<Donation, $this>
     */
    public function lastDonation(): HasOne
    {
        return $this->hasOne(Donation::class)->ofMany(
            ['donated_at' => 'max', 'id' => 'max'],
            fn (Builder $query) => $query->whereIn('status', DonationStatus::countingForInterval()),
        );
    }

    /**
     * Age in whole years on the given date.
     */
    public function ageOn(CarbonInterface $date): int
    {
        return (int) $this->date_of_birth->diffInYears($date);
    }

    /**
     * Deferred on the given day (default today): deferred_until is that day or later.
     */
    public function isDeferred(?CarbonInterface $date = null): bool
    {
        return $this->deferred_until !== null
            && $this->deferred_until->greaterThanOrEqualTo(($date ?? now())->copy()->startOfDay());
    }

    /**
     * Donors who pass the age, weight, deferral and interval rules on a date.
     * It mirrors EligibilityService so lists can filter in SQL; the hemoglobin
     * rule only applies at donation time and isn't part of it.
     *
     * @param  Builder<Donor>  $query
     */
    public function scopeEligibleOn(Builder $query, CarbonInterface $date): void
    {
        $day = $date->copy()->startOfDay();

        $query
            ->whereDate('date_of_birth', '<=', $day->copy()->subYears(config('bloodbank.eligibility.min_age')))
            ->whereDate('date_of_birth', '>', $day->copy()->subYears(config('bloodbank.eligibility.max_age') + 1))
            ->where('weight_kg', '>=', config('bloodbank.eligibility.min_weight_kg'))
            ->where(fn (Builder $q) => $q->whereNull('deferred_until')->orWhereDate('deferred_until', '<', $day))
            ->whereDoesntHave('donations', function (Builder $donations) use ($day) {
                $donations->whereIn('status', DonationStatus::countingForInterval())
                    ->where(function (Builder $recent) use ($day) {
                        foreach (DonationType::cases() as $type) {
                            $recent->orWhere(fn (Builder $q) => $q
                                ->where('donation_type', $type)
                                ->where('donated_at', '>', $day->copy()->subDays($type->intervalDays())->endOfDay()));
                        }
                    });
            });
    }

    /**
     * Donors who fail at least one of the rules in scopeEligibleOn().
     *
     * @param  Builder<Donor>  $query
     */
    public function scopeNotEligibleOn(Builder $query, CarbonInterface $date): void
    {
        $query->whereNotIn('donors.id', Donor::query()->eligibleOn($date)->select('donors.id'));
    }

    /**
     * Next free donor code, e.g. DN-00042.
     */
    public static function nextDonorCode(): string
    {
        $last = static::withTrashed()->max('donor_code');
        $number = $last ? (int) substr($last, 3) + 1 : 1;

        return sprintf('DN-%05d', $number);
    }
}
