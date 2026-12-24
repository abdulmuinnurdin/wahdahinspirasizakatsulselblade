<?php

namespace Tests\Unit\Services;

use App\Contracts\CampaignDonationSource;
use App\Http\Services\DonationTransactionCampaignDonationSource;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\ProgramCampaign\ProgramCampaign;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Total donasi per Campaign untuk dashboard Program (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-31). */
class DonationTransactionCampaignDonationSourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_container_binds_transaction_based_source(): void
    {
        $source = app(CampaignDonationSource::class);

        $this->assertInstanceOf(DonationTransactionCampaignDonationSource::class, $source);
        $this->assertTrue($source->isAvailable());
    }

    public function test_totals_count_success_and_cancel_requested_but_not_cancelled_or_unrestricted(): void
    {
        $campaign = ProgramCampaign::factory()->create();
        $other = ProgramCampaign::factory()->create();

        DonationTransaction::factory()->create(['campaign_id' => $campaign->id, 'amount' => 100000, 'status' => DonationTransaction::STATUS_SUCCESS]);
        DonationTransaction::factory()->create([
            'campaign_id' => $campaign->id, 'amount' => 50000, 'status' => DonationTransaction::STATUS_SUCCESS, 'verified_at' => now(),
        ]);
        DonationTransaction::factory()->create(['campaign_id' => $campaign->id, 'amount' => 25000, 'status' => DonationTransaction::STATUS_CANCEL_REQUESTED]);
        DonationTransaction::factory()->create(['campaign_id' => $campaign->id, 'amount' => 999999, 'status' => DonationTransaction::STATUS_CANCELLED]);
        // Dana Tidak Terikat: tidak dihitung pada Campaign mana pun.
        DonationTransaction::factory()->create(['campaign_id' => null, 'amount' => 777777]);
        DonationTransaction::factory()->create(['campaign_id' => $other->id, 'amount' => 10000]);

        $totals = app(DonationTransactionCampaignDonationSource::class)->totalsByCampaign([$campaign->id]);

        $this->assertSame([$campaign->id => 175000.0], $totals);
    }

    public function test_campaign_without_counted_transactions_is_absent(): void
    {
        $campaign = ProgramCampaign::factory()->create();
        DonationTransaction::factory()->create(['campaign_id' => $campaign->id, 'status' => DonationTransaction::STATUS_CANCELLED]);

        $this->assertSame([], app(DonationTransactionCampaignDonationSource::class)->totalsByCampaign([$campaign->id]));
        $this->assertSame([], app(DonationTransactionCampaignDonationSource::class)->totalsByCampaign([]));
    }
}
