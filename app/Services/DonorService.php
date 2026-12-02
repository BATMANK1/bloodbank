<?php

namespace App\Services;

use App\Models\Donor;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Donor accounts: self-registration, walk-in registration by staff, profile
 * changes, deferrals and removal.
 */
class DonorService
{
    /**
     * Create the user, give it the donor role and create the donor profile with
     * a new donor code, all in one transaction (SPEC §5 Accounts).
     *
     * @param  array{name: string, email: string, phone: string, national_id: string, gender: string, date_of_birth: string, weight_kg: float|string, city: string, address?: string|null}  $data
     * @param  string|null  $password  Null for a walk-in donor: a random password is set and they can use "Forgot password" later.
     */
    public function register(array $data, ?string $password = null): Donor
    {
        return DB::transaction(function () use ($data, $password): Donor {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($password ?? Str::password(32)),
            ]);

            $user->assignRole(config('permissions.default_role'));

            return Donor::create([
                'user_id' => $user->id,
                'donor_code' => Donor::nextDonorCode(),
                'national_id' => $data['national_id'],
                'gender' => $data['gender'],
                'date_of_birth' => $data['date_of_birth'],
                'weight_kg' => $data['weight_kg'],
                'city' => $data['city'],
                'address' => $data['address'] ?? null,
            ]);
        });
    }

    /**
     * Staff edit: contact details on the user, medical profile on the donor.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Donor $donor, array $data): void
    {
        DB::transaction(function () use ($donor, $data): void {
            $donor->user()->update([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);

            $donor->update([
                'national_id' => $data['national_id'],
                'gender' => $data['gender'],
                'date_of_birth' => $data['date_of_birth'],
                'weight_kg' => $data['weight_kg'],
                'city' => $data['city'],
                'address' => $data['address'] ?? null,
            ]);
        });
    }

    /**
     * The fields a donor may change about themselves.
     *
     * @param  array{phone: string, city: string, address?: string|null}  $data
     */
    public function updateOwnProfile(Donor $donor, array $data): void
    {
        DB::transaction(function () use ($donor, $data): void {
            $donor->user()->update(['phone' => $data['phone']]);
            $donor->update([
                'city' => $data['city'],
                'address' => $data['address'] ?? null,
            ]);
        });
    }

    /**
     * Defer the donor up to and including the given date.
     */
    public function defer(Donor $donor, CarbonInterface $until, string $reason): void
    {
        $donor->update([
            'deferred_until' => $until->toDateString(),
            'deferral_reason' => $reason,
        ]);
    }

    public function clearDeferral(Donor $donor): void
    {
        $donor->update(['deferred_until' => null, 'deferral_reason' => null]);
    }

    /**
     * Soft-delete the donor and deactivate their login, so a removed donor
     * can't use the portal any more. Their donation history is kept.
     */
    public function delete(Donor $donor): void
    {
        DB::transaction(function () use ($donor): void {
            $user = $donor->user()->firstOrFail();
            $user->update(['is_active' => false]);
            $user->tokens()->delete();
            $donor->delete();
        });
    }
}
