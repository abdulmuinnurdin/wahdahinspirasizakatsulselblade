<?php

namespace App\JsonApi\Serializers;

use App\JsonApi\JsonApi;
use App\Models\DonationTransaction\DonationTransactionCancellation;
use App\Support\ApiFormat;

/** Pengajuan Batal (docs/prd/feature/22-penghimpunan-transaksi.md §4.6). */
final class DonationTransactionCancellationSerializer
{
    /** Bentuk JSON:API satu Pengajuan Batal. `decision` null berarti masih menunggu keputusan. */
    public static function resource(DonationTransactionCancellation $cancellation): array
    {
        return [
            'type' => 'donation-transaction-cancellations',
            'id' => (string) $cancellation->getKey(),
            'attributes' => [
                'reason' => $cancellation->reason,
                'requested_at' => $cancellation->requested_at?->toIso8601String(),
                'requested_at_formatted' => ApiFormat::datetime($cancellation->requested_at),
                'requested_by_name' => $cancellation->relationLoaded('requestedBy') ? $cancellation->requestedBy?->name : null,
                // null = masih terbuka (menunggu keputusan).
                'decision' => $cancellation->decision,
                'decision_note' => $cancellation->decision_note,
                'decided_at' => $cancellation->decided_at?->toIso8601String(),
                'decided_at_formatted' => ApiFormat::datetime($cancellation->decided_at),
                'decided_by_name' => $cancellation->relationLoaded('decidedBy') ? $cancellation->decidedBy?->name : null,
            ],
            'relationships' => [
                'transaction' => self::toOne('donation-transactions', $cancellation->donation_transaction_id),
                'requested-by' => self::toOne('users', $cancellation->requested_by),
                'decided-by' => self::toOne('users', $cancellation->decided_by),
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $cancellations): array
    {
        $result = [];

        foreach ($cancellations as $cancellation) {
            $result[] = self::resource($cancellation);
        }

        return $result;
    }

    public static function document(DonationTransactionCancellation $cancellation): array
    {
        return JsonApi::document(self::resource($cancellation), ['included' => self::included([$cancellation])]);
    }

    /**
     * Transaksi (beserta relasinya yang sudah di-eager-load) dan user pengaju/pemutus.
     *
     * @param  iterable<DonationTransactionCancellation>  $cancellations
     * @return array<int, array<string, mixed>>
     */
    public static function included(iterable $cancellations): array
    {
        $included = [];
        $transactions = [];

        foreach ($cancellations as $cancellation) {
            if ($cancellation->relationLoaded('transaction') && $cancellation->transaction) {
                $transactions[$cancellation->donation_transaction_id] = $cancellation->transaction;
                $included['donation-transactions:'.$cancellation->donation_transaction_id] = DonationTransactionSerializer::resource($cancellation->transaction);
            }

            foreach (['requestedBy', 'decidedBy'] as $relation) {
                if ($cancellation->relationLoaded($relation) && $cancellation->{$relation}) {
                    $user = $cancellation->{$relation};
                    $included['users:'.$user->id] = ['type' => 'users', 'id' => (string) $user->id, 'attributes' => ['name' => $user->name]];
                }
            }
        }

        foreach (DonationTransactionSerializer::included(array_values($transactions)) as $resource) {
            $included[$resource['type'].':'.$resource['id']] = $resource;
        }

        return array_values($included);
    }

    private static function toOne(string $type, int|string|null $id): array
    {
        return ['data' => $id ? ['type' => $type, 'id' => (string) $id] : null];
    }
}
