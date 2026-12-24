<?php

namespace App\JsonApi\Serializers;

use App\Http\Services\NotificationService;
use App\Support\ApiFormat;
use Illuminate\Notifications\DatabaseNotification;

/** Teks Notifikasi dirender dalam bahasa user saat request, bukan saat dikirim (ADR-0002). */
final class NotificationSerializer
{
    /**
     * Bentuk JSON:API satu Notifikasi. Judul dan isinya diterjemahkan ke bahasa aktif saat dibaca
     * (ADR 0002).
     */
    public static function resource(DatabaseNotification $notification): array
    {
        $presented = app(NotificationService::class)->present($notification->data);

        return [
            'type' => 'notifications',
            'id' => (string) $notification->getKey(),
            'attributes' => [
                'notification_type' => $notification->type,
                'title' => $presented['title'],
                'body' => $presented['body'],
                'resource_type' => $presented['resource_type'],
                'resource_id' => $presented['resource_id'],
                'url' => $presented['url'],
                'read_at' => $notification->read_at?->toIso8601String(),
                'read_at_formatted' => ApiFormat::datetime($notification->read_at),
                'created_at' => $notification->created_at?->toIso8601String(),
                'created_at_formatted' => ApiFormat::datetime($notification->created_at),
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $notifications): array
    {
        $result = [];

        foreach ($notifications as $notification) {
            $result[] = self::resource($notification);
        }

        return $result;
    }
}
