<?php

namespace App\Exports;

use App\Exports\Concerns\BindsTextSafely;
use App\Http\Services\DonationTransactionService;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\User;
use App\Support\ApiFormat;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

/**
 * Export Excel Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §15 CR-E-01):
 * List Donasi Program, History Pundi/Kotak, dan History Donasi Donatur, sesuai filter aktif.
 * Query = DonationTransactionService::filteredQuery() yang sama dengan list (scope unit).
 * Portal internal: nama Donatur tetap ditulis, dengan kolom Hamba Allah (BR-PHM-23).
 */
class DonationTransactionExport implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping
{
    use BindsTextSafely;

    /** @param  array<string, mixed>  $filters  sudah dinormalisasi ParsesDonationTransactionFilters */
    public function __construct(private User $viewer, private array $filters) {}

    /**
     * Memakai query dan scope unit yang sama dengan halaman list, jadi isi file sama dengan yang
     * boleh dilihat user.
     *
     * @return Builder<DonationTransaction>
     */
    public function query(): Builder
    {
        return app(DonationTransactionService::class)->filteredQuery($this->viewer, $this->filters)
            ->with([
                'organizationUnit:id,name',
                'donatur:id,donatur_code,name',
                'ziscoContainer:id,code',
                'donaturCategory:id,name',
                'campaign:id,name,program_id',
                'campaign.program:id,name',
                'paymentMethod:id,name',
                'receivingAccount:id,account_number,account_name',
                'recordedBy:id,name',
                'verifiedBy:id,name',
            ])
            ->orderByDesc('received_date')
            ->orderByDesc('id');
    }

    /** @return list<string> */
    public function headings(): array
    {
        return array_map(fn (string $key) => __('penghimpunan.exports.'.$key), [
            'transaction_number', 'received_date', 'recorded_at', 'source', 'donatur_code', 'donatur_name',
            'anonymous', 'container_code', 'fund_type', 'campaign', 'program', 'payment_method',
            'receiving_account', 'unit', 'amount', 'status', 'verified', 'verified_by', 'verified_at',
            'recorded_by', 'notes',
        ]);
    }

    /**
     * Satu baris Excel per transaksi. Urutan kolomnya harus sama dengan headings().
     *
     * @param  DonationTransaction  $transaction
     * @return list<string|float>
     */
    public function map($transaction): array
    {
        $account = $transaction->receivingAccount;

        return [
            $transaction->transaction_number,
            ApiFormat::date($transaction->received_date) ?? '-',
            ApiFormat::datetime($transaction->created_at) ?? '-',
            __('penghimpunan.exports.source_'.$transaction->source),
            $transaction->donatur?->donatur_code ?? '-',
            $transaction->donatur?->name ?? '-',
            __('penghimpunan.exports.'.($transaction->is_anonymous ? 'yes' : 'no')),
            $transaction->ziscoContainer?->code ?? '-',
            $transaction->donaturCategory?->name ?? '-',
            $transaction->campaign?->name ?? '-',
            $transaction->campaign?->program?->name ?? '-',
            $transaction->paymentMethod?->name ?? '-',
            $account ? $account->account_name.' - '.$account->account_number : '-',
            $transaction->organizationUnit?->name ?? '-',
            (float) $transaction->amount,
            __('penghimpunan.program_transactions.status_'.$transaction->status),
            __('penghimpunan.exports.'.($transaction->isVerified() ? 'yes' : 'no')),
            $transaction->verifiedBy?->name ?? '-',
            ApiFormat::datetime($transaction->verified_at) ?? '-',
            $transaction->recordedBy?->name ?? '-',
            $transaction->notes ?? '-',
        ];
    }
}
