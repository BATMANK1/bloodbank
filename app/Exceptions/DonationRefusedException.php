<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown by DonationService::record() when the donor may not donate now.
 * No donation is stored. $deferred tells whether the donor was deferred
 * (low hemoglobin).
 */
class DonationRefusedException extends RuntimeException
{
    /**
     * @param  list<string>  $reasons  Translated reasons.
     */
    public function __construct(public readonly array $reasons, public readonly bool $deferred = false)
    {
        parent::__construct(implode(' ', $reasons));
    }
}
