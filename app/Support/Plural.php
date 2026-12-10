<?php

namespace App\Support;

class Plural
{
    /**
     * Русское склонение по числу: Plural::make(12, ['объявление', 'объявления', 'объявлений']) → "12 объявлений".
     *
     * @param  array{0: string, 1: string, 2: string}  $forms  для 1, для 2–4, для 5–20
     */
    public static function make(int $n, array $forms): string
    {
        $mod100 = $n % 100;
        $mod10 = $n % 10;

        $form = match (true) {
            $mod100 >= 11 && $mod100 <= 14 => $forms[2],
            $mod10 === 1 => $forms[0],
            $mod10 >= 2 && $mod10 <= 4 => $forms[1],
            default => $forms[2],
        };

        return $n.' '.$form;
    }
}
