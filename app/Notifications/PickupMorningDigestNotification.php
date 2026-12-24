<?php

namespace App\Notifications;

/**
 * Ringkasan pagi Petugas Penjemputan (docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10):
 * jumlah jadwal hari ini + Terlambat yang ditugaskan kepadanya. Dikirim oleh
 * SendPickupMorningDigestJob; tidak dibuat bila kedua jumlah nol. Teks disimpan sebagai
 * translation key (ADR 0002), dirender NotificationService::present().
 */
class PickupMorningDigestNotification extends InAppNotification
{
    public function __construct(public int $todayCount, public int $overdueCount, public string $date)
    {
        parent::__construct();
    }

    public function notificationType(): string
    {
        return 'pickup_schedule.morning_digest';
    }

    protected function title(): array
    {
        return ['key' => 'notification.pickup_schedule.morning_digest_title'];
    }

    protected function body(): array
    {
        return ['key' => 'notification.pickup_schedule.morning_digest_body', 'params' => [
            'today' => $this->todayCount,
            'overdue' => $this->overdueCount,
            'date' => ['date' => $this->date],
        ]];
    }

    /** Halaman Jadwal Penjemputan belum membaca filter dari query string: link ke daftar jadwal. */
    protected function link(): ?array
    {
        return ['route' => 'penghimpunan.pickup-schedules.index'];
    }
}
