<?php

namespace App\Http\Resources;

use BackedEnum;
use Carbon\CarbonInterface;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Base class for our API Resources: enums are sent as their value plus the
 * translated label (Accept-Language), and times as ISO 8601 strings.
 */
abstract class ApiResource extends JsonResource
{
    /**
     * @return array{value: string, label: string}|null
     */
    protected function enum(?BackedEnum $case): ?array
    {
        if ($case === null) {
            return null;
        }

        return [
            'value' => (string) $case->value,
            'label' => method_exists($case, 'label') ? $case->label() : (string) $case->value,
        ];
    }

    /**
     * A moment in time, e.g. "2026-12-02T09:30:00+03:00".
     */
    protected function dateTime(?CarbonInterface $value): ?string
    {
        return $value?->toIso8601String();
    }

    /**
     * A calendar date, e.g. "2026-12-02".
     */
    protected function date(?CarbonInterface $value): ?string
    {
        return $value?->toDateString();
    }
}
