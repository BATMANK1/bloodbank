<?php

namespace App\Enums\Concerns;

/**
 * Gives an enum a value => translated label list, ready for <select> inputs.
 */
trait HasOptions
{
    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
