<?php

namespace App\JsonApi\Serializers;

use App\Models\Amil\Amil;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\ApiFormat;

/** Mengubah Pundi/Kotak menjadi resource JSON:API bertipe `zisco-containers`. */
final class ZiscoContainerSerializer
{
    /**
     * Bentuk JSON:API satu Pundi/Kotak. Jadwal berikutnya dan total terhimpun hanya ikut kalau
     * dimuat oleh query.
     */
    public static function resource(ZiscoContainer $container): array
    {
        return [
            'type' => 'zisco-containers',
            'id' => (string) $container->getKey(),
            'attributes' => [
                // msd-laravel-url §2.5: token untuk href halaman Blade edit; `id` tetap plain.
                'url_key' => $container->encryptedRouteKey(),
                'type' => $container->type,
                'code' => $container->code,
                'status' => $container->status,
                'status_changed_at' => $container->status_changed_at?->toIso8601String(),
                'status_changed_at_formatted' => ApiFormat::datetime($container->status_changed_at),
                'status_note' => $container->status_note,
                'pickup_interval_days' => $container->pickup_interval_days,
                'placed_at' => $container->placed_at?->toDateString(),
                'placed_at_formatted' => ApiFormat::date($container->placed_at),
                'location_note' => $container->location_note,
                // Jadwal berikutnya = jadwal terbuka (FR-PHM-03), bila relasinya di-eager-load.
                ...self::nextPickup($container),
                // Total terhimpun (FR-PHM-03), bila di-load lewat withSum/loadSum.
                ...self::totalCollected($container),
                'created_at' => $container->created_at?->toIso8601String(),
                'created_at_formatted' => ApiFormat::datetime($container->created_at),
            ],
            'relationships' => [
                'donatur' => ['data' => ['type' => 'donaturs', 'id' => (string) $container->donatur_id]],
                'organization-unit' => ['data' => ['type' => 'organization-units', 'id' => (string) $container->organization_unit_id]],
                'preferred-amil' => [
                    'data' => $container->preferred_amil_id ? ['type' => 'amils', 'id' => (string) $container->preferred_amil_id] : null,
                ],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $containers): array
    {
        $result = [];

        foreach ($containers as $container) {
            $result[] = self::resource($container);
        }

        return $result;
    }

    /**
     * Donatur, unit pemilik, dan Petugas Langganan (relasi wajib di-eager-load), tanpa duplikat.
     *
     * @param  iterable<ZiscoContainer>  $containers
     * @return array<int, array<string, mixed>>
     */
    public static function included(iterable $containers): array
    {
        $included = [];

        foreach ($containers as $container) {
            if ($container->relationLoaded('donatur') && $container->donatur) {
                $included['donaturs:'.$container->donatur_id] = [
                    'type' => 'donaturs',
                    'id' => (string) $container->donatur_id,
                    'attributes' => [
                        'donatur_code' => $container->donatur->donatur_code,
                        'name' => $container->donatur->name,
                    ],
                    'relationships' => [
                        'donatur-type' => ['data' => ['type' => 'donatur-types', 'id' => (string) $container->donatur->donatur_type_id]],
                    ],
                ];
            }

            if ($container->relationLoaded('organizationUnit') && $container->organizationUnit) {
                $included['organization-units:'.$container->organization_unit_id] = [
                    'type' => 'organization-units',
                    'id' => (string) $container->organization_unit_id,
                    'attributes' => ['name' => $container->organizationUnit->name],
                ];
            }

            if ($container->relationLoaded('preferredAmil') && $container->preferredAmil) {
                $included['amils:'.$container->preferred_amil_id] = self::amil($container->preferredAmil);
            }
        }

        return array_values($included);
    }

    /**
     * Jadwal penjemputan berikutnya, hanya kalau relasi `openPickupSchedule` di-eager-load.
     *
     * @return array<string, mixed>
     */
    private static function nextPickup(ZiscoContainer $container): array
    {
        if (! $container->relationLoaded('openPickupSchedule')) {
            return [];
        }

        $schedule = $container->openPickupSchedule;

        return [
            'next_pickup_date' => $schedule?->scheduled_date?->toDateString(),
            'next_pickup_date_formatted' => ApiFormat::date($schedule?->scheduled_date),
            'next_pickup_overdue' => (bool) $schedule?->isOverdue(),
        ];
    }

    /** @return array<string, mixed> */
    private static function totalCollected(ZiscoContainer $container): array
    {
        if (! array_key_exists('total_collected', $container->getAttributes())) {
            return [];
        }

        $total = number_format((float) $container->getAttribute('total_collected'), 2, '.', '');

        return ['total_collected' => $total, 'total_collected_formatted' => ApiFormat::rupiah($total)];
    }

    /** Resource ringkas Amil untuk included dan lookup Petugas Langganan. */
    public static function amil(Amil $amil): array
    {
        return [
            'type' => 'amils',
            'id' => (string) $amil->getKey(),
            'attributes' => [
                'code' => $amil->code,
                'full_name' => $amil->full_name,
            ],
        ];
    }
}
