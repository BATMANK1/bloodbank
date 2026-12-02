<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'phone', 'locale', 'is_active', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The donor profile, for users with the donor role.
     *
     * @return HasOne<Donor, $this>
     */
    public function donor(): HasOne
    {
        return $this->hasOne(Donor::class);
    }

    /**
     * Donations this user recorded as technician.
     *
     * @return HasMany<Donation, $this>
     */
    public function recordedDonations(): HasMany
    {
        return $this->hasMany(Donation::class, 'technician_id');
    }

    /**
     * Screenings this user entered.
     *
     * @return HasMany<Screening, $this>
     */
    public function screenings(): HasMany
    {
        return $this->hasMany(Screening::class, 'tested_by');
    }

    /**
     * Hospital requests this user created.
     *
     * @return HasMany<BloodRequest, $this>
     */
    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class, 'requested_by');
    }

    /**
     * Hospital requests this user approved.
     *
     * @return HasMany<BloodRequest, $this>
     */
    public function approvedBloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class, 'approved_by');
    }

    /**
     * Blood drives this user created.
     *
     * @return HasMany<BloodDrive, $this>
     */
    public function createdBloodDrives(): HasMany
    {
        return $this->hasMany(BloodDrive::class, 'created_by');
    }

    /**
     * Search by name, email or phone.
     *
     * @param  Builder<User>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('name', 'like', "%$term%")
            ->orWhere('email', 'like', "%$term%")
            ->orWhere('phone', 'like', "%$term%"));
    }

    /**
     * Only users that are allowed to log in.
     *
     * @param  Builder<User>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
