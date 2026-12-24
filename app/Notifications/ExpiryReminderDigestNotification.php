<?php

namespace App\Notifications;

use App\Support\ApiFormat;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * BR-EXP-02: rekap gabungan untuk admin HR, lewat mail dan in-app (PRD 21 Q5). ASUMSI belum
 * dikonfirmasi user (OQ-EXP-02): penerima = seluruh user dengan permission `amil.manage`.
 */
class ExpiryReminderDigestNotification extends InAppNotification
{
    /** @param array<int, array{source_key: string, item_name: string, expires_at: string}> $items  source_key diterjemahkan saat render (ADR-0002) */
    public function __construct(public array $items)
    {
        parent::__construct();
    }

    public function notificationType(): string
    {
        return 'expiry.digest';
    }

    protected function extraChannels(object $notifiable): array
    {
        return ['mail'];
    }

    protected function title(): array
    {
        return ['key' => 'hr.expiry_reminder.digest_subject'];
    }

    /** Isi lengkap ada di email; Notifikasi cukup jumlah + tanggal, lalu membuka daftar Amil. */
    protected function body(): array
    {
        return ['key' => 'hr.expiry_reminder.digest_body', 'params' => [
            'count' => count($this->items),
            'date' => ['date' => $this->items[0]['expires_at'] ?? null],
        ]];
    }

    protected function link(): ?array
    {
        return ['route' => 'amil.index'];
    }

    /** Email ringkasan, satu baris per data yang akan kedaluwarsa. */
    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)->subject(__('hr.expiry_reminder.digest_subject'));

        foreach ($this->items as $item) {
            $message->line(__('hr.expiry_reminder.body', [
                'item' => $item['item_name'],
                'source' => __($item['source_key']),
                'date' => ApiFormat::date($item['expires_at']),
            ]));
        }

        return $message;
    }
}
