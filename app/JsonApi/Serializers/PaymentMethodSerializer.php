<?php

namespace App\JsonApi\Serializers;

use App\Models\PaymentMethod\PaymentMethod;

/** Mengubah metode pembayaran menjadi resource JSON:API bertipe `payment-methods`. */
final class PaymentMethodSerializer
{
    /** Bentuk JSON:API satu metode pembayaran. */
    public static function resource(PaymentMethod $paymentMethod): array
    {
        return [
            'type' => 'payment-methods',
            'id' => (string) $paymentMethod->getKey(),
            'attributes' => [
                'group' => $paymentMethod->group,
                'name' => $paymentMethod->name,
                'is_active' => $paymentMethod->is_active,
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $paymentMethods): array
    {
        $result = [];

        foreach ($paymentMethods as $paymentMethod) {
            $result[] = self::resource($paymentMethod);
        }

        return $result;
    }
}
