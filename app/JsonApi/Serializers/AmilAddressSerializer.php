<?php

namespace App\JsonApi\Serializers;

use App\Models\AmilAddress\AmilAddress;

final class AmilAddressSerializer
{
    public static function resource(AmilAddress $address): array
    {
        return [
            'type' => 'amil-addresses',
            'id' => (string) $address->getKey(),
            'attributes' => [
                'amil_id' => $address->amil_id,
                'address_type' => $address->address_type,
                'address' => $address->address,
                'postal_code' => $address->postal_code,
                'is_primary' => $address->is_primary,
            ],
        ];
    }
}
