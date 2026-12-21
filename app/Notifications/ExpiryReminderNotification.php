<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** BR-EXP-03: wajib queue. Dikirim ke Amil pemilik data (.prd/feature/12-expiry-reminder.md). */
class ExpiryReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $channelLog = 'queue';

    /** @param  string  $sourceKey  translation key, diterjemahkan saat render dengan bahasa penerima (ADR-0002). */
    public function __construct(
        public string $sourceKey,
        public string $itemName,
        public string $expiresAt,
    ) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('hr.expiry_reminder.subject'))
            ->line(__('hr.expiry_reminder.body', [
                'item' => $this->itemName,
                'source' => __($this->sourceKey),
                'date' => $this->expiresAt,
            ]));
    }
}
