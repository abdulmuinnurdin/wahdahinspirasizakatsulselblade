<?php

namespace App\View\Components\Penghimpunan;

use App\Http\Services\DonationTransactionService;
use App\Models\DonationTransaction\DonationTransaction;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\View\Component;

/**
 * Filter + ringkasan total transaksi (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-08,
 * Q31), dipakai ulang oleh semua List/History transaksi: Donasi Program, Verifikasi, dan
 * nanti History Pundi/Kotak/Donatur. Data dimuat lewat GET /api/v1/donation-transactions
 * dan /donation-transactions/summary dengan query filter yang sama.
 *
 * Pemakaian: `<x-penghimpunan.transaction-filters prefix="trx" :fixed="['source' => 'program']" :hide="['source']" />`
 * lalu di JS: `var filters = TransactionFilters.create('trx', { onApply: function () { loadTable(1); } });`
 * dan tambahkan `filters.queryString()` ke URL list.
 */
class TransactionFilters extends Component
{
    /** Semua kunci filter yang dikenal komponen ini (urutan tampil). */
    public const FILTERS = [
        'date_from', 'date_to', 'organization_unit_id', 'donatur_category_id', 'campaign_id',
        'payment_method_id', 'receiving_account_id', 'recorded_by', 'status', 'verification',
        'source', 'search',
    ];

    /** @var array<string, mixed> */
    public array $options;

    /**
     * @param  string  $prefix  prefix id elemen, unik per halaman
     * @param  array<string, string|int>  $fixed  filter yang selalu dikirim dan tidak bisa diubah user
     * @param  array<int, string>  $hide  kunci filter yang disembunyikan
     * @param  bool  $exportable  tampilkan tombol Export Excel (PRD 22 §15 CR-E-01) untuk pemegang izin export
     */
    public function __construct(
        Request $request,
        DonationTransactionService $service,
        public string $prefix = 'trx',
        public array $fixed = [],
        public array $hide = [],
        public bool $showSummary = true,
        public bool $exportable = false,
    ) {
        $this->options = $service->filterOptions($request->user());
        // Filter yang sudah dikunci tidak perlu dipilih lagi.
        $this->hide = array_values(array_unique([...$hide, ...array_keys($fixed)]));
    }

    public function shows(string $filter): bool
    {
        return ! in_array($filter, $this->hide, true);
    }

    /** @return array<int, string> */
    public function statuses(): array
    {
        return DonationTransaction::STATUSES;
    }

    public function render(): View
    {
        return view('components.penghimpunan.transaction-filters');
    }
}
