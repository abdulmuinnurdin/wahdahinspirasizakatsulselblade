<?php

namespace Tests\Unit\Actions\Penghimpunan;

use App\Actions\Penghimpunan\GenerateDonationReceiptPdfAction;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\PaymentMethod\PaymentMethod;
use App\Models\ReceivingAccount\ReceivingAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Tests\Concerns\BuildsPenghimpunanScenario;
use Tests\Concerns\BuildsRegionalScope;
use Tests\TestCase;

/** Isi kwitansi (docs/prd/feature/22-penghimpunan-transaksi.md §15 CR-C-06/07/09), tanpa membaca biner PDF. */
class GenerateDonationReceiptPdfActionTest extends TestCase
{
    use BuildsPenghimpunanScenario, BuildsRegionalScope, RefreshDatabase;

    private GenerateDonationReceiptPdfAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-23 02:30:00'));
        $this->buildPenghimpunanUnits();
        $this->action = app(GenerateDonationReceiptPdfAction::class);
    }

    private function transaction(array $attributes = []): DonationTransaction
    {
        return DonationTransaction::factory()->create([
            'organization_unit_id' => $this->units['outletA']->id,
            'donatur_id' => $this->donaturIn(0)->id,
            'donatur_category_id' => $this->fundType(DonaturCategory::FUND_TYPE_ZAKAT)->id,
            'payment_method_id' => $this->cashMethod()->id,
            'receiving_account_id' => null,
            'transaction_number' => 'TRX-202612-000001',
            'amount' => '150000.00',
            'received_date' => '2026-12-20',
            'is_anonymous' => false,
            ...$attributes,
        ]);
    }

    public function test_receipt_shows_donor_amount_in_words_and_unit(): void
    {
        $recorder = User::factory()->create(['name' => 'Amil Pencatat']);
        $transaction = $this->transaction(['recorded_by' => $recorder->id]);

        $data = $this->action->viewData($transaction);

        $this->assertSame('TRX-202612-000001', $data['number']);
        $this->assertSame($transaction->donatur->name, $data['donorName']);
        $this->assertSame('Rp. 150.000,-', $data['amount']);
        $this->assertSame('Seratus lima puluh ribu rupiah', $data['amountInWords']);
        $this->assertSame('20 Desember 2026', $data['receivedDate']);
        $this->assertSame($this->units['outletA']->name, $data['unitName']);
        $this->assertSame('Amil Pencatat', $data['receivedBy']);
        $this->assertNull($data['campaign']);
        $this->assertNull($data['receivingAccount']);
        $this->assertNull($data['logoPath']);
        // Waktu cetak dalam zona waktu tampilan (WITA), bukan UTC.
        $this->assertSame('23 Desember 2026, 10:30', $data['issuedAt']);
    }

    public function test_anonymous_transaction_always_prints_hamba_allah(): void
    {
        $transaction = $this->transaction(['is_anonymous' => true]);

        $data = $this->action->viewData($transaction);
        $html = view('pdf.penghimpunan.receipt', $data)->render();

        $this->assertSame('Hamba Allah', $data['donorName']);
        $this->assertStringContainsString('Hamba Allah', $html);
        $this->assertStringNotContainsString($transaction->donatur->name, $html);
    }

    public function test_receipt_stays_indonesian_when_app_locale_is_english(): void
    {
        App::setLocale('en');
        $transaction = $this->transaction();

        $data = $this->action->viewData($transaction);
        $html = view('pdf.penghimpunan.receipt', $data)->render();

        $this->assertSame('20 Desember 2026', $data['receivedDate']);
        $this->assertStringContainsString('KWITANSI', $html);
        $this->assertStringContainsString('Telah terima dari', $html);
        $this->assertSame('kwitansi-TRX-202612-000001.pdf', $this->action->filename($transaction));
    }

    public function test_campaign_and_receiving_account_are_printed(): void
    {
        $transfer = PaymentMethod::query()->create(['group' => PaymentMethod::GROUP_BANK_TRANSFER, 'name' => 'BSI', 'is_active' => true]);
        $account = ReceivingAccount::query()->create([
            'payment_method_id' => $transfer->id,
            'account_number' => '7001234567',
            'account_name' => 'Wahdah Inspirasi Zakat',
            'organization_unit_id' => $this->units['outletA']->id,
            'is_active' => true,
        ]);
        $campaign = $this->campaignFor($this->units['outletA'], null, ['name' => 'Zakat Fitrah'], ['name' => 'Ramadhan']);
        $transaction = $this->transaction([
            'payment_method_id' => $transfer->id,
            'receiving_account_id' => $account->id,
            'campaign_id' => $campaign->id,
        ]);

        $data = $this->action->viewData($transaction);

        $this->assertSame('Zakat Fitrah - Ramadhan', $data['campaign']);
        $this->assertSame('Wahdah Inspirasi Zakat - 7001234567', $data['receivingAccount']);
        $this->assertSame($transfer->name, $data['paymentMethod']);
    }

    public function test_pdf_is_rendered(): void
    {
        $this->assertStringStartsWith('%PDF', $this->action->execute($this->transaction()));
    }
}
