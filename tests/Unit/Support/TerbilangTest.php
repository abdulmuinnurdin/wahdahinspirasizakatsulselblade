<?php

namespace Tests\Unit\Support;

use App\Support\Terbilang;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TerbilangTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            'nol' => ['0.00', 'Nol rupiah'],
            'satuan' => ['7', 'Tujuh rupiah'],
            'sebelas' => ['11', 'Sebelas rupiah'],
            'belasan' => ['15', 'Lima belas rupiah'],
            'puluhan' => ['40', 'Empat puluh rupiah'],
            'seratus' => ['100', 'Seratus rupiah'],
            'ratusan' => ['999', 'Sembilan ratus sembilan puluh sembilan rupiah'],
            'seribu' => ['1000', 'Seribu rupiah'],
            'seribu lebih' => ['1250', 'Seribu dua ratus lima puluh rupiah'],
            'ribuan' => ['150000.00', 'Seratus lima puluh ribu rupiah'],
            'seratus ribu satu' => ['100001', 'Seratus ribu satu rupiah'],
            'jutaan' => ['2500000', 'Dua juta lima ratus ribu rupiah'],
            'satu juta' => ['1000000', 'Satu juta rupiah'],
            'miliar' => ['1000000000', 'Satu miliar rupiah'],
            'sen' => ['5000.50', 'Lima ribu rupiah lima puluh sen'],
            'sen satu digit' => ['5000.5', 'Lima ribu rupiah lima puluh sen'],
            'minus' => ['-5000', 'Minus lima ribu rupiah'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_amount_is_spelled_in_indonesian(string $amount, string $expected): void
    {
        $this->assertSame($expected, Terbilang::rupiah($amount));
    }

    public function test_numeric_input_is_accepted(): void
    {
        $this->assertSame('Seratus lima puluh ribu rupiah', Terbilang::rupiah(150000));
        $this->assertSame('Lima ribu rupiah lima puluh sen', Terbilang::rupiah(5000.5));
    }
}
