<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * The answer of EligibilityService::check(): can this donor give blood on
 * that date, and if not, why not and from when.
 */
final readonly class EligibilityResult
{
    /**
     * @param  list<string>  $reasons  Translated sentences, empty when eligible.
     * @param  CarbonImmutable|null  $nextEligibleDate  The checked date when eligible; null when no date can be given (too old, too light).
     */
    public function __construct(
        public bool $eligible,
        public array $reasons,
        public ?CarbonImmutable $nextEligibleDate,
    ) {}

    /**
     * @return array{eligible: bool, reasons: list<string>, next_eligible_date: string|null}
     */
    public function toArray(): array
    {
        return [
            'eligible' => $this->eligible,
            'reasons' => $this->reasons,
            'next_eligible_date' => $this->nextEligibleDate?->toDateString(),
        ];
    }
}
