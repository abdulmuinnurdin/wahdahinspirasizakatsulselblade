<?php

namespace App\JsonApi\Serializers;

use App\Models\DeviceToken\DeviceToken;
use App\Support\ApiFormat;

final class DeviceTokenSerializer
{
    public static function resource(DeviceToken $deviceToken): array
    {
        return [
            'type' => 'device-tokens',
            'id' => (string) $deviceToken->getKey(),
            'attributes' => [
                'token' => $deviceToken->token,
                'platform' => $deviceToken->platform,
                'last_used_at' => $deviceToken->last_used_at?->toIso8601String(),
                'last_used_at_formatted' => ApiFormat::datetime($deviceToken->last_used_at),
            ],
        ];
    }
}
