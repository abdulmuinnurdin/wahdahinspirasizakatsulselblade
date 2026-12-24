<?php

namespace Tests\Unit\Services;

use App\Http\Services\DonationTransactionNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Nomor Transaksi Penghimpunan TRX-YYYYMM-000001 (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-20). */
class DonationTransactionNumberServiceTest extends TestCase
{
    use RefreshDatabase;

    private function nextNumber(): string
    {
        return DB::transaction(fn () => app(DonationTransactionNumberService::class)->next());
    }

    public function test_numbers_are_sequential_and_padded_within_a_month(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $this->assertSame('TRX-202612-000001', $this->nextNumber());
        $this->assertSame('TRX-202612-000002', $this->nextNumber());
        $this->assertSame('TRX-202612-000003', $this->nextNumber());
    }

    public function test_numbers_are_unique_across_many_recordings(): void
    {
        $this->travelTo(Carbon::parse('2026-12-10 09:00:00'));

        $numbers = [];

        for ($i = 0; $i < 25; $i++) {
            $numbers[] = $this->nextNumber();
        }

        $this->assertCount(25, array_unique($numbers));
        $this->assertDatabaseHas('donation_transaction_counters', ['period' => '202612', 'last_number' => 25]);
    }

    public function test_sequence_resets_in_a_new_month(): void
    {
        $this->travelTo(Carbon::parse('2026-12-31 23:00:00'));
        $this->nextNumber();
        $this->assertSame('TRX-202612-000002', $this->nextNumber());

        $this->travelTo(Carbon::parse('2027-01-01 08:00:00'));

        $this->assertSame('TRX-202701-000001', $this->nextNumber());
        $this->assertDatabaseHas('donation_transaction_counters', ['period' => '202612', 'last_number' => 2]);
    }

    public function test_explicit_date_selects_its_own_period(): void
    {
        $this->assertSame(
            'TRX-202603-000001',
            DB::transaction(fn () => app(DonationTransactionNumberService::class)->next(Carbon::parse('2026-03-15'))),
        );
    }
}
