<?php

namespace App\Http\Services;

use App\Contracts\CampaignDonationSource;
use App\Models\DonationTransaction\DonationTransaction;

/**
 * "Total Donasi Diterima" per Campaign untuk dashboard Program (PRD 16 FR-PRG-10), dibaca dari
 * Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md BR-PHM-31): status
 * `success` dan `cancel_requested`, terverifikasi maupun belum. Yang `cancelled` dan Dana
 * Tidak Terikat (`campaign_id` kosong) tidak dihitung.
 */
class DonationTransactionCampaignDonationSource implements CampaignDonationSource
{
    public function isAvailable(): bool
    {
        return true;
    }

    /** Total donasi per Campaign, hanya dari transaksi berstatus terhitung (COUNTED_STATUSES). */
    public function totalsByCampaign(array $campaignIds): array
    {
        if ($campaignIds === []) {
            return [];
        }

        return DonationTransaction::query()
            ->whereIn('campaign_id', $campaignIds)
            ->whereIn('status', DonationTransaction::COUNTED_STATUSES)
            ->groupBy('campaign_id')
            ->selectRaw('campaign_id, SUM(amount) as total')
            ->toBase()
            ->get()
            ->mapWithKeys(fn ($row) => [(int) $row->campaign_id => (float) $row->total])
            ->all();
    }
}
