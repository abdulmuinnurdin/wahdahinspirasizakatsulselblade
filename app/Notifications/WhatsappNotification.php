<?php

namespace App\Notifications;

use App\Notifications\Channels\WhatsappChannel;
use App\Support\TraceId;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Dasar semua Notification WhatsApp (PRD 13). Use case konkret (expiry reminder, leave
 * approval, dst — PRD masing-masing) cukup extends class ini dan mengisi toWhatsapp()
 * dengan teks dari __() (BR-WA-10 / AC-WA-06). Kalau juga butuh email, override via().
 *
 * - BR-WA-03: implements ShouldQueue (bukan cuma trait Queueable).
 * - BR-WA-05 / FR-WA-05: default 3 tries, backoff 10/30/60 detik — default skill
 *   msd-laravel-notification; nilai final per use case masih OQ-WA-06, override
 *   $tries / backoff() di subclass bila perlu.
 * - failed(): eskalasi ke `urgent` setelah retry habis.
 * - $traceId: trace asal di-capture saat dibuat lalu dipulihkan WhatsappChannel di worker.
 *   Subclass yang punya constructor sendiri WAJIB memanggil parent::__construct().
 */
abstract class WhatsappNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $headerLog = '[WhatsappNotification] => ';

    protected $channelLog = 'queue';

    public int $tries = 3;

    public ?string $traceId = null;

    public function __construct()
    {
        $this->traceId = TraceId::current();
    }

    /** @return array<int, int> detik antar percobaan */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return [WhatsappChannel::class];
    }

    abstract public function toWhatsapp(object $notifiable): string;

    public function failed(Throwable $exception): void
    {
        $traceId = $this->traceId ?? TraceId::current();

        Log::channel('urgent')->error(
            $this->headerLog.'FAILED => '.$traceId.' => failed : retry habis',
            ['trace_id' => $traceId, 'source' => 'api', 'notification' => static::class, 'error' => $exception->getMessage()]
        );
    }
}
