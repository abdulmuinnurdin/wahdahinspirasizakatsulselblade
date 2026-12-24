<?php

namespace App\Contracts;

/**
 * Sumber "Total Donasi Diterima" per Campaign untuk dashboard Program
 * (docs/prd/feature/16-program-management.md §2.3, FR-PRG-10).
 *
 * Implementasi: App\Http\Services\DonationTransactionCampaignDonationSource (membaca
 * `donation_transactions.campaign_id`, PRD 22 BR-PHM-31), di-bind di
 * AppServiceProvider::register(). Dana tidak terikat (campaign_id null) tidak dihitung.
 */
interface CampaignDonationSource
{
    /** false = data donasi belum bisa dibaca, jadi angka 0 bukan berarti "belum ada donasi". */
    public function isAvailable(): bool;

    /**
     * @param  array<int, int>  $campaignIds
     * @return array<int, float> campaign_id => total donasi; campaign tanpa donasi boleh tidak ada.
     */
    public function totalsByCampaign(array $campaignIds): array;
}
