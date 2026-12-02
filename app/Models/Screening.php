<?php

namespace App\Models;

use App\Enums\ScreeningResult;
use Database\Factories\ScreeningFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lab screening of one donation. Staff-only data: donors never see it.
 */
#[Fillable([
    'donation_id', 'tested_by', 'tested_at', 'blood_type_id',
    'hiv', 'hbv', 'hcv', 'syphilis', 'malaria', 'result', 'notes',
])]
class Screening extends Model
{
    /** @use HasFactory<ScreeningFactory> */
    use HasFactory;

    /** The infection markers tested on every donation. */
    public const MARKERS = ['hiv', 'hbv', 'hcv', 'syphilis', 'malaria'];

    protected function casts(): array
    {
        return [
            'tested_at' => 'datetime',
            'hiv' => 'boolean',
            'hbv' => 'boolean',
            'hcv' => 'boolean',
            'syphilis' => 'boolean',
            'malaria' => 'boolean',
            'result' => ScreeningResult::class,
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
     * @return BelongsTo<User, $this>
     */
    public function tester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tested_by');
    }

    /**
     * @return BelongsTo<BloodType, $this>
     */
    public function bloodType(): BelongsTo
    {
        return $this->belongsTo(BloodType::class);
    }

    /**
     * True when at least one marker is reactive.
     */
    public function hasReactiveMarker(): bool
    {
        foreach (self::MARKERS as $marker) {
            if ($this->{$marker}) {
                return true;
            }
        }

        return false;
    }
}
