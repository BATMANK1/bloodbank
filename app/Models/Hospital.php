<?php

namespace App\Models;

use Database\Factories\HospitalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A hospital that requests blood units.
 */
#[Fillable(['code', 'name', 'city', 'phone', 'email', 'address', 'is_active'])]
class Hospital extends Model
{
    /** @use HasFactory<HospitalFactory> */
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<BloodRequest, $this>
     */
    public function bloodRequests(): HasMany
    {
        return $this->hasMany(BloodRequest::class);
    }

    /**
     * @param  Builder<Hospital>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Next free hospital code, e.g. HSP-011.
     */
    public static function nextCode(): string
    {
        $last = static::withTrashed()->max('code');
        $number = $last ? (int) substr($last, 4) + 1 : 1;

        return sprintf('HSP-%03d', $number);
    }
}
