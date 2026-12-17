<?php

namespace Tests\Unit\Support;

use App\Support\WhatsappNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WhatsappNumberTest extends TestCase
{
    public static function validNumbers(): array
    {
        return [
            'local 08' => ['081234567890', '6281234567890'],
            'plus 62' => ['+6281234567890', '6281234567890'],
            'plain 62' => ['6281234567890', '6281234567890'],
            'with separators' => ['+62 812-3456-7890', '6281234567890'],
            'with parentheses and dots' => ['(0812) 3456.7890', '6281234567890'],
            'shortest valid' => ['0812345678', '62812345678'],
        ];
    }

    public static function invalidNumbers(): array
    {
        return [
            'empty' => [''],
            'letters' => ['0812abc4567'],
            'landline' => ['0211234567'],
            'too short' => ['08123456'],
            'too long' => ['08123456789012'],
            'foreign plus prefix' => ['+6581234567'],
            'missing leading 8' => ['62212345678'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function test_normalizes_accepted_formats_to_canonical_62_digits(string $input, string $expected): void
    {
        $this->assertSame($expected, WhatsappNumber::normalize($input));
        $this->assertTrue(WhatsappNumber::isValid($input));
    }

    #[DataProvider('invalidNumbers')]
    public function test_rejects_invalid_numbers(string $input): void
    {
        $this->assertNull(WhatsappNumber::normalize($input));
        $this->assertFalse(WhatsappNumber::isValid($input));
    }

    public function test_mask_hides_middle_digits_for_logging(): void
    {
        $this->assertSame('62812****7890', WhatsappNumber::mask('6281234567890'));
        $this->assertSame('*****', WhatsappNumber::mask('12345'));
    }

    public function test_null_stays_null(): void
    {
        $this->assertNull(WhatsappNumber::normalize(null));
    }
}
