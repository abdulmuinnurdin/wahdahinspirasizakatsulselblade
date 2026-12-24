<?php

namespace App\JsonApi\Serializers;

use App\Models\ReceivingAccount\ReceivingAccount;

/** Mengubah Rekening Penerimaan menjadi resource JSON:API bertipe `receiving-accounts`. */
final class ReceivingAccountSerializer
{
    /** Bentuk JSON:API satu Rekening Penerimaan. */
    public static function resource(ReceivingAccount $account): array
    {
        return [
            'type' => 'receiving-accounts',
            'id' => (string) $account->getKey(),
            'attributes' => [
                'account_number' => $account->account_number,
                'account_name' => $account->account_name,
                'is_active' => $account->is_active,
            ],
            'relationships' => [
                'payment-method' => ['data' => ['type' => 'payment-methods', 'id' => (string) $account->payment_method_id]],
                'organization-unit' => ['data' => ['type' => 'organization-units', 'id' => (string) $account->organization_unit_id]],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $accounts): array
    {
        $result = [];

        foreach ($accounts as $account) {
            $result[] = self::resource($account);
        }

        return $result;
    }

    /**
     * Metode Pembayaran dan unit pemilik (relasi wajib di-eager-load), tanpa duplikat.
     *
     * @param  iterable<ReceivingAccount>  $accounts
     * @return array<int, array<string, mixed>>
     */
    public static function included(iterable $accounts): array
    {
        $included = [];

        foreach ($accounts as $account) {
            if ($account->relationLoaded('paymentMethod') && $account->paymentMethod) {
                $included['payment-methods:'.$account->payment_method_id] = PaymentMethodSerializer::resource($account->paymentMethod);
            }

            if ($account->relationLoaded('organizationUnit') && $account->organizationUnit) {
                $included['organization-units:'.$account->organization_unit_id] = [
                    'type' => 'organization-units',
                    'id' => (string) $account->organization_unit_id,
                    'attributes' => ['name' => $account->organizationUnit->name],
                ];
            }
        }

        return array_values($included);
    }
}
