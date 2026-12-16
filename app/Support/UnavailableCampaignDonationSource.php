<?php

namespace App\Support;

use App\Contracts\CampaignDonationSource;

/** Placeholder selama modul Transaksi Donasi belum ada (AC-PRG-14). */
final class UnavailableCampaignDonationSource implements CampaignDonationSource
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function totalsByCampaign(array $campaignIds): array
    {
        return [];
    }
}
