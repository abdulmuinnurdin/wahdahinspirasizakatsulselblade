<?php

namespace App\JsonApi\Serializers;

use App\JsonApi\JsonApi;
use App\Models\DonationTransaction\DonationTransaction;
use App\Models\DonationTransaction\DonationTransactionCancellation;
use App\Models\DonaturCategory\DonaturCategory;
use App\Models\ProgramCampaign\ProgramCampaign;
use App\Support\ApiFormat;

/** Transaksi Penghimpunan (docs/prd/feature/22-penghimpunan-transaksi.md §4.5). */
final class DonationTransactionSerializer
{
    /**
     * Bentuk JSON:API satu Transaksi Penghimpunan. Bukti transfer hanya berupa flag dan nama file,
     * tanpa path.
     */
    public static function resource(DonationTransaction $transaction): array
    {
        $resource = [
            'type' => 'donation-transactions',
            'id' => (string) $transaction->getKey(),
            'attributes' => [
                // msd-laravel-url §2.5: token untuk href halaman Blade detail; `id` tetap plain.
                'url_key' => $transaction->encryptedRouteKey(),
                'transaction_number' => $transaction->transaction_number,
                'source' => $transaction->source,
                'amount' => (string) $transaction->amount,
                'amount_formatted' => ApiFormat::rupiah($transaction->amount),
                'received_date' => $transaction->received_date?->toDateString(),
                'received_date_formatted' => ApiFormat::date($transaction->received_date),
                // Waktu pencatatan sebenarnya (Q26), terpisah dari tanggal terima.
                'recorded_at' => $transaction->created_at?->toIso8601String(),
                'recorded_at_formatted' => ApiFormat::datetime($transaction->created_at),
                'is_anonymous' => (bool) $transaction->is_anonymous,
                'notes' => $transaction->notes,
                'status' => $transaction->status,
                'verified_at' => $transaction->verified_at?->toIso8601String(),
                'verified_at_formatted' => ApiFormat::datetime($transaction->verified_at),
                // File privat: hanya flag + nama asli, tanpa path/disk (skill msd-laravel-upload §6).
                'has_proof' => $transaction->hasProof(),
                'proof_original_name' => $transaction->proof_original_name,
            ],
            'relationships' => [
                'organization-unit' => self::toOne('organization-units', $transaction->organization_unit_id),
                'donatur' => self::toOne('donaturs', $transaction->donatur_id),
                // Hanya Transaksi Zisco (§4.5): Pundi/Kotak sumber dan jadwal penjemputannya.
                'zisco-container' => self::toOne('zisco-containers', $transaction->zisco_container_id),
                'pickup-schedule' => self::toOne('pickup-schedules', $transaction->pickup_schedule_id),
                'donatur-category' => self::toOne('donatur-categories', $transaction->donatur_category_id),
                'campaign' => self::toOne('program-campaigns', $transaction->campaign_id),
                'payment-method' => self::toOne('payment-methods', $transaction->payment_method_id),
                'receiving-account' => self::toOne('receiving-accounts', $transaction->receiving_account_id),
                'recorded-by' => self::toOne('users', $transaction->recorded_by),
                'verified-by' => self::toOne('users', $transaction->verified_by),
            ],
        ];

        if ($transaction->relationLoaded('cancellations')) {
            $resource['relationships']['cancellations'] = [
                'data' => $transaction->cancellations->map(fn (DonationTransactionCancellation $cancellation) => [
                    'type' => 'donation-transaction-cancellations',
                    'id' => (string) $cancellation->getKey(),
                ])->values()->all(),
            ];
        }

        return $resource;
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $transactions): array
    {
        $result = [];

        foreach ($transactions as $transaction) {
            $result[] = self::resource($transaction);
        }

        return $result;
    }

    public static function document(DonationTransaction $transaction): array
    {
        return JsonApi::document(self::resource($transaction), ['included' => self::included([$transaction])]);
    }

    /**
     * Nama relasi yang sudah di-eager-load, tanpa duplikat (JSON:API compound document).
     *
     * @param  iterable<DonationTransaction>  $transactions
     * @return array<int, array<string, mixed>>
     */
    public static function included(iterable $transactions): array
    {
        $included = [];

        foreach ($transactions as $transaction) {
            if ($transaction->relationLoaded('organizationUnit') && $transaction->organizationUnit) {
                $included['organization-units:'.$transaction->organization_unit_id] = self::named('organization-units', $transaction->organizationUnit->id, [
                    'name' => $transaction->organizationUnit->name,
                ]);
            }

            if ($transaction->relationLoaded('donatur') && $transaction->donatur) {
                $included['donaturs:'.$transaction->donatur_id] = self::named('donaturs', $transaction->donatur->id, [
                    'donatur_code' => $transaction->donatur->donatur_code,
                    'name' => $transaction->donatur->name,
                    'url_key' => $transaction->donatur->encryptedRouteKey(),
                ]);
            }

            if ($transaction->relationLoaded('ziscoContainer') && $transaction->ziscoContainer) {
                $included['zisco-containers:'.$transaction->zisco_container_id] = self::named('zisco-containers', $transaction->ziscoContainer->id, [
                    'type' => $transaction->ziscoContainer->type,
                    'code' => $transaction->ziscoContainer->code,
                ]);
            }

            if ($transaction->relationLoaded('donaturCategory') && $transaction->donaturCategory) {
                $included['donatur-categories:'.$transaction->donatur_category_id] = self::named('donatur-categories', $transaction->donaturCategory->id, [
                    'name' => $transaction->donaturCategory->name,
                    'fund_type' => $transaction->donaturCategory->fund_type,
                ]);
            }

            if ($transaction->relationLoaded('campaign') && $transaction->campaign) {
                $campaign = $transaction->campaign;
                $program = $campaign->relationLoaded('program') ? $campaign->program : null;

                $included['program-campaigns:'.$campaign->id] = self::named('program-campaigns', $campaign->id, [
                    'name' => $campaign->name,
                    'program_name' => $program?->name,
                    'program_code' => $program?->program_code,
                ]);
            }

            if ($transaction->relationLoaded('paymentMethod') && $transaction->paymentMethod) {
                $included['payment-methods:'.$transaction->payment_method_id] = PaymentMethodSerializer::resource($transaction->paymentMethod);
            }

            if ($transaction->relationLoaded('receivingAccount') && $transaction->receivingAccount) {
                $account = $transaction->receivingAccount;
                $included['receiving-accounts:'.$account->id] = self::named('receiving-accounts', $account->id, [
                    'account_number' => $account->account_number,
                    'account_name' => $account->account_name,
                ]);
            }

            foreach (['recordedBy', 'verifiedBy'] as $relation) {
                if ($transaction->relationLoaded($relation) && $transaction->{$relation}) {
                    $user = $transaction->{$relation};
                    $included['users:'.$user->id] = self::named('users', $user->id, ['name' => $user->name]);
                }
            }

            if ($transaction->relationLoaded('cancellations')) {
                foreach ($transaction->cancellations as $cancellation) {
                    $included['donation-transaction-cancellations:'.$cancellation->id] = self::cancellation($cancellation);
                }
            }
        }

        return array_values($included);
    }

    /**
     * Satu pilihan Campaign form transaksi (BR-PHM-18/19): nama Program dan Jenis Dana Program
     * (bila ada, berarti terkunci) disertakan langsung supaya form tidak perlu request lagi.
     */
    public static function campaignOption(ProgramCampaign $campaign): array
    {
        $program = $campaign->program;
        $category = $program?->donaturCategory;

        return [
            'type' => 'program-campaigns',
            'id' => (string) $campaign->getKey(),
            'attributes' => [
                'name' => $campaign->name,
                'status' => $campaign->status,
                'program_name' => $program?->name,
                'program_code' => $program?->program_code,
                'locked_donatur_category_id' => $category?->id,
                'locked_donatur_category_name' => $category?->name,
                'locked_fund_type' => $category?->fund_type,
            ],
            'relationships' => [
                'program' => self::toOne('programs', $program?->id),
                'donatur-category' => self::toOne('donatur-categories', $category?->id),
            ],
        ];
    }

    /** @return array<string, mixed> Jenis Dana yang bisa dipilih manual (BR-PHM-19). */
    public static function fundTypeOption(DonaturCategory $category): array
    {
        return ['id' => (string) $category->id, 'name' => $category->name, 'fund_type' => $category->fund_type];
    }

    /** Pengajuan Batal dalam bentuk ringkas untuk `included`. */
    private static function cancellation(DonationTransactionCancellation $cancellation): array
    {
        return [
            'type' => 'donation-transaction-cancellations',
            'id' => (string) $cancellation->getKey(),
            'attributes' => [
                'reason' => $cancellation->reason,
                'requested_at' => $cancellation->requested_at?->toIso8601String(),
                'requested_at_formatted' => ApiFormat::datetime($cancellation->requested_at),
                'requested_by_name' => $cancellation->relationLoaded('requestedBy') ? $cancellation->requestedBy?->name : null,
                'decision' => $cancellation->decision,
                'decision_note' => $cancellation->decision_note,
                'decided_at' => $cancellation->decided_at?->toIso8601String(),
                'decided_at_formatted' => ApiFormat::datetime($cancellation->decided_at),
                'decided_by_name' => $cancellation->relationLoaded('decidedBy') ? $cancellation->decidedBy?->name : null,
            ],
        ];
    }

    private static function named(string $type, int|string $id, array $attributes): array
    {
        return ['type' => $type, 'id' => (string) $id, 'attributes' => $attributes];
    }

    private static function toOne(string $type, int|string|null $id): array
    {
        return ['data' => $id ? ['type' => $type, 'id' => (string) $id] : null];
    }
}
