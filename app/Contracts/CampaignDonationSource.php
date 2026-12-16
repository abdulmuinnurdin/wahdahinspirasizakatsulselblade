<?php

namespace App\Contracts;

/**
 * Sumber "Total Donasi Diterima" per Campaign untuk dashboard Program
 * (.prd/feature/16-program-management.md §2.3, FR-PRG-10).
 *
 * Modul Transaksi Donasi belum ada. Saat modul itu dibuat, cukup buat implementasi baru
 * yang membaca `donation_transactions.campaign_id` lalu ganti binding di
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
