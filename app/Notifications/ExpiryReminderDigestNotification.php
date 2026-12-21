<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * BR-EXP-02: rekap gabungan untuk admin HR. ASUMSI belum dikonfirmasi user (OQ-EXP-02):
 * penerima = seluruh user dengan permission `amil.manage` (reuse permission existing).
 */
class ExpiryReminderDigestNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $channelLog = 'queue';

    /** @param array<int, array{source_key: string, item_name: string, expires_at: string}> $items  source_key diterjemahkan saat render (ADR-0002) */
    public function __construct(public array $items) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)->subject(__('hr.expiry_reminder.digest_subject'));

        foreach ($this->items as $item) {
            $message->line(__('hr.expiry_reminder.body', [
                'item' => $item['item_name'],
                'source' => __($item['source_key']),
                'date' => $item['expires_at'],
            ]));
        }

        return $message;
    }
}
