<?php

namespace App\Notifications;

use App\Support\ApiFormat;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * BR-EXP-03: wajib queue. Dikirim ke Amil pemilik data (docs/prd/feature/12-expiry-reminder.md),
 * lewat mail dan in-app (PRD 21 Q5).
 */
class ExpiryReminderNotification extends InAppNotification
{
    /** @param  string  $sourceKey  translation key, diterjemahkan saat render dengan bahasa penerima (ADR-0002). */
    public function __construct(
        public string $sourceKey,
        public string $itemName,
        public string $expiresAt,
        public ?int $amilId = null,
    ) {
        parent::__construct();
    }

    public function notificationType(): string
    {
        return 'expiry.reminder';
    }

    protected function extraChannels(object $notifiable): array
    {
        return ['mail'];
    }

    protected function title(): array
    {
        return ['key' => 'hr.expiry_reminder.subject'];
    }

    protected function body(): array
    {
        return ['key' => 'hr.expiry_reminder.body', 'params' => [
            'item' => $this->itemName,
            'source' => ['key' => $this->sourceKey],
            'date' => ['date' => $this->expiresAt],
        ]];
    }

    protected function resource(): ?array
    {
        return $this->amilId ? ['type' => 'amils', 'id' => $this->amilId] : null;
    }

    protected function link(): ?array
    {
        return $this->amilId ? ['route' => 'amil.show', 'encrypted' => ['amil' => $this->amilId]] : null;
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('hr.expiry_reminder.subject'))
            ->line(__('hr.expiry_reminder.body', [
                'item' => $this->itemName,
                'source' => __($this->sourceKey),
                'date' => ApiFormat::date($this->expiresAt),
            ]));
    }
}
