<?php

namespace App\Notifications\Channels;

use App\Contracts\WhatsappGatewayContract;
use App\Support\TraceId;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

/**
 * FR-WA-03 (docs/prd/feature/13-whatsapp-notification-infrastructure.md): custom notification
 * channel WhatsApp. Memanggil WhatsappGatewayContract — TIDAK ada HTTP call langsung di sini
 * (AC-WA-01) — dan mencatat sukses/gagal ke channel `api` dengan trace_id (AC-WA-02).
 *
 * Pemakaian di Notification: `via()` mengembalikan WhatsappChannel::class, class punya
 * `toWhatsapp($notifiable): string`, dan notifiable punya `routeNotificationForWhatsapp()`
 * (User → nomor WA profil Amil). Nomor kosong → dilewati (bukan error), karena kolom
 * whatsapp_number masih opsional.
 */
class WhatsappChannel
{
    protected $headerLog = '[WhatsappChannel] => ';

    protected $channelLog = 'api';

    public function __construct(protected WhatsappGatewayContract $gateway) {}

    /**
     * Mengirim lewat gateway WhatsApp. Penerima tanpa nomor dilewati, dan error gateway dilempar
     * ulang supaya queue mencoba lagi.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        // Notification queued membawa trace_id dari proses asal (msd-laravel-logging §4.2):
        // pakai itu di worker, jangan generate trace baru.
        if (property_exists($notification, 'traceId') && is_string($notification->traceId) && $notification->traceId !== '') {
            TraceId::set($notification->traceId);
        }

        $traceId = TraceId::current();
        $context = [
            'trace_id' => $traceId,
            'notification' => $notification::class,
            'notifiable_type' => $notifiable::class,
            'notifiable_id' => method_exists($notifiable, 'getKey') ? $notifiable->getKey() : null,
        ];

        $phoneNumber = method_exists($notifiable, 'routeNotificationFor')
            ? $notifiable->routeNotificationFor('whatsapp', $notification)
            : null;

        if (! is_string($phoneNumber) || trim($phoneNumber) === '') {
            Log::channel($this->channelLog)->info(
                $this->headerLog.'SEND => '.$traceId.' => resolveRecipient : SKIPPED no whatsapp number',
                $context
            );

            return;
        }

        if (! method_exists($notification, 'toWhatsapp')) {
            throw new LogicException($notification::class.' must define toWhatsapp() to use WhatsappChannel.');
        }

        $message = (string) $notification->toWhatsapp($notifiable);

        try {
            $this->gateway->send($phoneNumber, $message);
        } catch (Throwable $e) {
            Log::channel($this->channelLog)->error(
                $this->headerLog.'SEND => '.$traceId.' => send : FAILED',
                $context + ['error' => $e->getMessage()]
            );

            throw $e;
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SEND => '.$traceId.' => send : SUCCESS',
            $context
        );
    }
}
