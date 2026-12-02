<?php

namespace App\Enums;

/**
 * Enums shown as a status badge: colour, icon and text together, so the
 * status is never shown by colour alone (SPEC §9).
 */
interface HasBadge
{
    public function label(): string;

    /** Bootstrap contextual colour, e.g. "success". */
    public function color(): string;

    /** Bootstrap Icons name without the "bi-" prefix. */
    public function icon(): string;
}
