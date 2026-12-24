<?php

namespace App\Notifications;

use App\Models\PickupSchedule\PickupSchedule;

/**
 * Petugas ditugaskan ke Jadwal Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md
 * FR-PHM-10): bagi tugas, ganti petugas, jadwal manual, atau otomatis dari Petugas Langganan.
 * Penerima = user milik Amil petugas. Data disalin saat dibuat, bukan model; teks disimpan
 * sebagai translation key (ADR 0002). Pelaku tidak menerima Notifikasi dari aksinya sendiri
 * (dicek InAppNotification::via()).
 */
class PickupScheduleAssignedNotification extends InAppNotification
{
    public int $scheduleId;

    public string $containerCode;

    public string $containerType;

    public string $scheduledDate;

    public function __construct(PickupSchedule $schedule, string $containerCode, string $containerType, ?int $actorId = null)
    {
        parent::__construct($actorId);

        $this->scheduleId = $schedule->id;
        $this->containerCode = $containerCode;
        $this->containerType = $containerType;
        $this->scheduledDate = $schedule->scheduled_date->toDateString();
    }

    public function notificationType(): string
    {
        return 'pickup_schedule.assigned';
    }

    protected function title(): array
    {
        return ['key' => 'notification.pickup_schedule.assigned_title'];
    }

    protected function body(): array
    {
        return ['key' => 'notification.pickup_schedule.assigned_body', 'params' => [
            'code' => $this->containerCode,
            'container' => ['key' => 'penghimpunan.zisco.'.$this->containerType.'.entity'],
            'date' => ['date' => $this->scheduledDate],
        ]];
    }

    protected function resource(): ?array
    {
        return ['type' => 'pickup-schedules', 'id' => $this->scheduleId];
    }

    protected function link(): ?array
    {
        return ['route' => 'penghimpunan.pickup-schedules.index'];
    }
}
