<?php

namespace App\Support;

class Money
{
    /** "1234567.50" → "1 234 567,50 ₸" (неразрывные пробелы). */
    public static function format(string|int|float|null $amount): string
    {
        return number_format((float) $amount, 2, ',', "\u{00A0}")."\u{00A0}₸";
    }
}
