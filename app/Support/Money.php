<?php

namespace App\Support;

class Money
{
    public static function format(?int $cents): string
    {
        if ($cents === null) {
            return '—';
        }

        return ($cents < 0 ? '-' : '').'$'.number_format(abs($cents) / 100, 2);
    }

    /** Parse user input like "125", "$125.50", "1,200" into cents. Returns null for blank input. */
    public static function parse(null|string|int|float $value): ?int
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        $clean = preg_replace('/[^0-9.\-]/', '', (string) $value);

        return is_numeric($clean) ? (int) round(((float) $clean) * 100) : null;
    }
}
