<?php

namespace App\Http\Controllers\Api\V1\Penghimpunan\Concerns;

use App\Http\Services\DonationTransactionService;
use App\Models\DonationTransaction\DonationTransaction;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Normalisasi query `filter[...]` Transaksi Penghimpunan (FR-PHM-08) — satu sumber untuk
 * list, ringkasan, dan "transaksi saya" Android supaya nama & aturan filter sama di semua klien.
 */
trait ParsesDonationTransactionFilters
{
    /**
     * Filter FR-PHM-08 (Q31) bersama untuk index dan summary.
     *
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        $campaign = $request->string('filter.campaign_id')->toString();

        return [
            'source' => $this->whitelisted($request, 'source', [DonationTransaction::SOURCE_PROGRAM, DonationTransaction::SOURCE_ZISCO]),
            'status' => $this->whitelistedList($request, 'status', DonationTransaction::STATUSES),
            'verification' => $this->whitelisted($request, 'verification', DonationTransactionService::VERIFICATION_FILTERS),
            'date_from' => $this->date($request, 'date_from'),
            'date_to' => $this->date($request, 'date_to'),
            'organization_unit_id' => $request->integer('filter.organization_unit_id') ?: null,
            'donatur_id' => $request->integer('filter.donatur_id') ?: null,
            'recorded_by' => $request->integer('filter.recorded_by') ?: null,
            'donatur_category_id' => $request->integer('filter.donatur_category_id') ?: null,
            'campaign_id' => $campaign === DonationTransactionService::FILTER_NONE
                ? DonationTransactionService::FILTER_NONE
                : ($request->integer('filter.campaign_id') ?: null),
            'program_id' => $request->integer('filter.program_id') ?: null,
            'payment_method_id' => $request->integer('filter.payment_method_id') ?: null,
            'receiving_account_id' => $request->integer('filter.receiving_account_id') ?: null,
            'zisco_container_id' => $request->integer('filter.zisco_container_id') ?: null,
            'search' => $request->string('filter.search')->toString() ?: null,
        ];
    }

    /** Daftar nilai dipisah koma, mis. `filter[status]=success,cancel_requested`. */
    private function whitelistedList(Request $request, string $filter, array $allowed): array
    {
        $values = array_values(array_filter(array_map('trim', explode(',', $request->string("filter.{$filter}")->toString()))));

        foreach ($values as $value) {
            if (! in_array($value, $allowed, true)) {
                throw new BadRequestHttpException(__('errors.donation_transaction.invalid_filter', ['filter' => $filter]));
            }
        }

        return array_values(array_unique($values));
    }

    /** Membaca filter tanggal berformat Y-m-d. Nilai yang tidak valid ditolak dengan 400. */
    private function date(Request $request, string $filter): ?string
    {
        $value = $request->string("filter.{$filter}")->toString();

        if ($value === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if (! $date || $date->format('Y-m-d') !== $value) {
            throw new BadRequestHttpException(__('errors.donation_transaction.invalid_filter', ['filter' => $filter]));
        }

        return $value;
    }

    /** Nilai filter enum di luar whitelist ditolak 400 (msd-laravel-jsonapi), bukan diabaikan diam-diam. */
    private function whitelisted(Request $request, string $filter, array $allowed): ?string
    {
        $value = $request->string("filter.{$filter}")->toString();

        if ($value === '') {
            return null;
        }

        if (! in_array($value, $allowed, true)) {
            throw new BadRequestHttpException(__('errors.donation_transaction.invalid_filter', ['filter' => $filter]));
        }

        return $value;
    }
}
