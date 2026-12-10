<?php

namespace App\Support;

/**
 * Нормализация и форматирование телефонов.
 * В БД телефон хранится как 11 цифр: 7XXXXXXXXXX.
 */
class Phone
{
    /**
     * Приводит телефон в любом формате к виду 7XXXXXXXXXX.
     * "+7 (701) 123-45-67", "8 701 123 45 67", "87011234567", "7011234567" → "77011234567".
     * Возвращает null, если строка не похожа на номер.
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        // Номер может содержать только цифры, пробелы, +, -, скобки.
        if (! preg_match('/^[\d\s+\-()]+$/', trim($value))) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        if (strlen($digits) === 10) {
            return '7'.$digits;
        }

        if (strlen($digits) === 11 && in_array($digits[0], ['7', '8'], true)) {
            return '7'.substr($digits, 1);
        }

        return null;
    }

    /** 77011234567 → +7 (701) 123-45-67 */
    public static function format(?string $phone): string
    {
        if ($phone === null || strlen($phone) !== 11) {
            return (string) $phone;
        }

        return sprintf(
            '+7 (%s) %s-%s-%s',
            substr($phone, 1, 3),
            substr($phone, 4, 3),
            substr($phone, 7, 2),
            substr($phone, 9, 2),
        );
    }
}
