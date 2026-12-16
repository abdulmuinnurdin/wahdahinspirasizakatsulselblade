<?php

namespace Tests\Unit\Support;

use App\Support\ApiFormat;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApiFormatTest extends TestCase
{
    public function test_date_uses_indonesian_month_name_for_indonesian_locale(): void
    {
        app()->setLocale('id');

        $this->assertSame('15 Desember 2026', ApiFormat::date('2026-12-15'));
        $this->assertSame('5 Agustus 2026', ApiFormat::date(Carbon::parse('2026-08-05')));
    }

    public function test_date_and_datetime_use_english_month_name_for_english_locale(): void
    {
        app()->setLocale('en');

        $this->assertSame('15 December 2026', ApiFormat::date('2026-12-15'));
        $this->assertSame('5 August 2026', ApiFormat::date(Carbon::parse('2026-08-05')));
        $this->assertSame('15 December 2026, 15:12', ApiFormat::datetime('2026-12-15 07:12:00'));
    }

    public function test_date_without_time_never_shifts_day(): void
    {
        config(['api-format.timezone' => 'America/New_York']);

        $this->assertSame('15 Desember 2026', ApiFormat::date('2026-12-15 00:00:00'));
    }

    public function test_date_with_time_uses_display_timezone_day(): void
    {
        $this->assertSame('16 Desember 2026', ApiFormat::date('2026-12-15 20:00:00'));
    }

    public function test_datetime_converts_to_display_timezone_without_mutating_input(): void
    {
        $value = Carbon::parse('2026-12-15 07:12:00', 'UTC');

        $this->assertSame('15 Desember 2026, 15:12', ApiFormat::datetime($value));
        $this->assertSame('2026-12-15 07:12:00', $value->toDateTimeString());
        $this->assertSame('1 Januari 2027, 00:30', ApiFormat::datetime('2026-12-31 16:30:00'));
    }

    #[DataProvider('rupiahProvider')]
    public function test_rupiah(int|float|string $value, string $expected): void
    {
        $this->assertSame($expected, ApiFormat::rupiah($value));
    }

    /** @return array<string, array{int|float|string, string}> */
    public static function rupiahProvider(): array
    {
        return [
            'decimal cast' => ['5000.00', 'Rp. 5.000,-'],
            'integer' => [1250000, 'Rp. 1.250.000,-'],
            'zero' => ['0.00', 'Rp. 0,-'],
            'zero integer' => [0, 'Rp. 0,-'],
            'with cents' => ['5000.50', 'Rp. 5.000,50'],
            'negative' => ['-5000.00', '-Rp. 5.000,-'],
            'column maximum' => ['9999999999999.99', 'Rp. 9.999.999.999.999,99'],
        ];
    }

    public function test_empty_values_return_null(): void
    {
        foreach ([null, ''] as $value) {
            $this->assertNull(ApiFormat::date($value));
            $this->assertNull(ApiFormat::datetime($value));
            $this->assertNull(ApiFormat::rupiah($value));
        }
    }
}
