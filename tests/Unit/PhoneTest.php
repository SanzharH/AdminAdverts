<?php

namespace Tests\Unit;

use App\Support\Phone;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneTest extends TestCase
{
    public static function validPhones(): array
    {
        return [
            ['+7 (701) 123-45-67'],
            ['8 701 123 45 67'],
            ['87011234567'],
            ['7011234567'],
            ['77011234567'],
        ];
    }

    #[DataProvider('validPhones')]
    public function test_normalizes_any_format(string $input): void
    {
        $this->assertSame('77011234567', Phone::normalize($input));
    }

    public function test_rejects_non_phones(): void
    {
        $this->assertNull(Phone::normalize('5abc'));
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize('user@geek.test'));
        $this->assertNull(Phone::normalize('17011234567'));
    }

    public function test_formats_for_display(): void
    {
        $this->assertSame('+7 (701) 123-45-67', Phone::format('77011234567'));
    }
}
