<?php

namespace App\JsonApi\Serializers;

use App\Models\PickupSchedule\PickupSchedule;
use App\Models\ZiscoContainer\ZiscoContainer;
use App\Support\ApiFormat;

/** Mengubah Jadwal Penjemputan menjadi resource JSON:API bertipe `pickup-schedules`. */
final class PickupScheduleSerializer
{
    /**
     * Bentuk JSON:API satu Jadwal Penjemputan. Status Terlambat dihitung saat dibaca, tidak
     * disimpan.
     */
    public static function resource(PickupSchedule $schedule): array
    {
        $systemPostponed = $schedule->isSystemPostponed();

        return [
            'type' => 'pickup-schedules',
            'id' => (string) $schedule->getKey(),
            'attributes' => [
                'scheduled_date' => $schedule->scheduled_date?->toDateString(),
                'scheduled_date_formatted' => ApiFormat::date($schedule->scheduled_date),
                'origin' => $schedule->origin,
                'status' => $schedule->status,
                // Terlambat dihitung saat dibaca, tidak disimpan (§4.4).
                'is_overdue' => $schedule->isOverdue(),
                'display_status' => $schedule->displayStatus(),
                'completed_at' => $schedule->completed_at?->toIso8601String(),
                'completed_at_formatted' => ApiFormat::datetime($schedule->completed_at),
                'collected_amount' => $schedule->collected_amount,
                'collected_amount_formatted' => ApiFormat::rupiah($schedule->collected_amount),
                // Alasan sistem disimpan sebagai translation key (BR-PHM-07), dirender sesuai bahasa.
                'postponed_reason' => $systemPostponed ? __($schedule->postponed_reason) : $schedule->postponed_reason,
                'is_system_postponed' => $systemPostponed,
                // History Pundi/Kotak: jumlah transaksi jadwal ini (hasil + koreksi, BR-PHM-28), bila di-load withCount.
                ...self::transactionCounts($schedule),
                'created_at' => $schedule->created_at?->toIso8601String(),
                'created_at_formatted' => ApiFormat::datetime($schedule->created_at),
            ],
            'relationships' => [
                'zisco-container' => ['data' => ['type' => 'zisco-containers', 'id' => (string) $schedule->zisco_container_id]],
                'amil' => ['data' => self::toOne('amils', $schedule->amil_id)],
                'collected-by-amil' => ['data' => self::toOne('amils', $schedule->collected_by_amil_id)],
                'donation-transaction' => ['data' => self::toOne('donation-transactions', $schedule->donation_transaction_id)],
                'rescheduled-schedule' => ['data' => self::toOne('pickup-schedules', $schedule->rescheduled_schedule_id)],
            ],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public static function collection(iterable $schedules): array
    {
        $result = [];

        foreach ($schedules as $schedule) {
            $result[] = self::resource($schedule);
        }

        return $result;
    }

    /**
     * Pundi/Kotak beserta Donatur & unit pemiliknya, dan petugas (relasi wajib di-eager-load),
     * tanpa duplikat.
     *
     * @param  iterable<PickupSchedule>  $schedules
     * @return array<int, array<string, mixed>>
     */
    public static function included(iterable $schedules): array
    {
        $included = [];

        foreach ($schedules as $schedule) {
            if ($schedule->relationLoaded('ziscoContainer') && $schedule->ziscoContainer) {
                $container = $schedule->ziscoContainer;
                $included['zisco-containers:'.$container->id] = self::container($container);

                if ($container->relationLoaded('donatur') && $container->donatur) {
                    $included['donaturs:'.$container->donatur_id] = [
                        'type' => 'donaturs',
                        'id' => (string) $container->donatur_id,
                        'attributes' => ['donatur_code' => $container->donatur->donatur_code, 'name' => $container->donatur->name],
                    ];
                }

                if ($container->relationLoaded('organizationUnit') && $container->organizationUnit) {
                    $included['organization-units:'.$container->organization_unit_id] = [
                        'type' => 'organization-units',
                        'id' => (string) $container->organization_unit_id,
                        'attributes' => ['name' => $container->organizationUnit->name],
                    ];
                }
            }

            if ($schedule->relationLoaded('amil') && $schedule->amil) {
                $included['amils:'.$schedule->amil_id] = ZiscoContainerSerializer::amil($schedule->amil);
            }

            if ($schedule->relationLoaded('collectedByAmil') && $schedule->collectedByAmil) {
                $included['amils:'.$schedule->collected_by_amil_id] = ZiscoContainerSerializer::amil($schedule->collectedByAmil);
            }
        }

        return array_values($included);
    }

    /** Resource ringkas Pundi/Kotak untuk included dan lookup jadwal manual. */
    public static function container(ZiscoContainer $container): array
    {
        return [
            'type' => 'zisco-containers',
            'id' => (string) $container->id,
            'attributes' => [
                'type' => $container->type,
                'code' => $container->code,
                'status' => $container->status,
            ],
            'relationships' => [
                'donatur' => ['data' => ['type' => 'donaturs', 'id' => (string) $container->donatur_id]],
                'organization-unit' => ['data' => ['type' => 'organization-units', 'id' => (string) $container->organization_unit_id]],
            ],
        ];
    }

    /**
     * Jumlah transaksi jadwal, hanya kalau query memuatnya lewat withCount.
     *
     * @return array<string, int>
     */
    private static function transactionCounts(PickupSchedule $schedule): array
    {
        $attributes = $schedule->getAttributes();

        if (! array_key_exists('transaction_count', $attributes)) {
            return [];
        }

        return [
            'transaction_count' => (int) $attributes['transaction_count'],
            'counted_transaction_count' => (int) ($attributes['counted_transaction_count'] ?? 0),
        ];
    }

    private static function toOne(string $type, mixed $id): ?array
    {
        return $id ? ['type' => $type, 'id' => (string) $id] : null;
    }
}
