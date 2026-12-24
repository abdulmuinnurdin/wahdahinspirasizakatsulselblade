<?php

namespace App\Notifications;

use App\Http\Services\NotificationService;
use App\Notifications\Channels\PushChannel;
use App\Support\TraceId;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Dasar semua Notifikasi in-app (docs/prd/feature/21-notification-locale-web-android.md).
 *
 * - Disimpan ke tabel `notifications` sebagai translation key + params, bukan teks jadi
 *   (ADR-0002); teks dirender saat dibaca lewat NotificationService::present().
 * - Dikirim real-time ke `private-App.Models.User.{id}` (broadcast) dengan teks yang sudah
 *   dirender dalam bahasa penerima (User::preferredLocale()), dan sebagai Push ke Perangkat
 *   Terdaftar kalau user punya device token.
 * - Pelaku tidak menerima Notifikasi dari aksinya sendiri, dan Akun Terhapus tidak menerima
 *   Notifikasi (Q6, Q7) — keduanya dicek di via(), jadi berlaku untuk semua turunan.
 * - Di-dispatch setelah transaction commit, supaya tidak terkirim kalau transaction rollback.
 * - Laravel memecah Notifikasi queued jadi satu job per channel, jadi retry (Q15) hanya
 *   mengulang channel yang gagal, tidak menggandakan baris database.
 */
abstract class InAppNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    protected $channelLog = 'queue';

    public string $traceId;

    public function __construct(public ?int $actorId = null)
    {
        $this->traceId = TraceId::current();
        $this->afterCommit();
    }

    /** Jenis Notifikasi, mis. `leave.approved`. Disimpan di kolom `type` dan dikirim ke client. */
    abstract public function notificationType(): string;

    /** @return array{key: string, params?: array<string, mixed>} */
    abstract protected function title(): array;

    /** @return array{key: string, params?: array<string, mixed>} */
    abstract protected function body(): array;

    /**
     * Data Terkait untuk client Android: `id` sama dengan `id` di response API (Q12).
     *
     * @return array{type: string, id: int|string}|null
     */
    protected function resource(): ?array
    {
        return null;
    }

    /**
     * Halaman web yang dibuka saat Notifikasi diklik. `encrypted` berisi parameter route
     * `{model:encrypted}` yang di-encode saat dirender (msd-laravel-url).
     *
     * @return array{route: string, params?: array<string, mixed>, encrypted?: array<string, int>}|null
     */
    protected function link(): ?array
    {
        return null;
    }

    /** Channel tambahan di luar in-app (mis. mail untuk expiry reminder). */
    protected function extraChannels(object $notifiable): array
    {
        return [];
    }

    /**
     * Channel pengiriman: in-app dan broadcast, ditambah Push kalau ada perangkat. Pelaku dan akun
     * terhapus tidak dikirimi.
     */
    public function via(object $notifiable): array
    {
        if ($this->isActor($notifiable) || $this->isDeletedAccount($notifiable)) {
            return [];
        }

        $channels = [...$this->extraChannels($notifiable), 'database', 'broadcast'];

        if (method_exists($notifiable, 'deviceTokens') && $notifiable->deviceTokens()->exists()) {
            $channels[] = PushChannel::class;
        }

        return $channels;
    }

    /** @return array<int, int> */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function databaseType(object $notifiable): string
    {
        return $this->notificationType();
    }

    public function broadcastType(): string
    {
        return $this->notificationType();
    }

    /** @return array<string, mixed> */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        TraceId::set($this->traceId);

        return new BroadcastMessage(app(NotificationService::class)->present($this->payload()));
    }

    /**
     * Push FCM (PRD 21 Q12): teks dirender dengan bahasa penerima saat dikirim; `data` dipakai
     * aplikasi Android untuk membuka layar yang tepat. Semua nilai `data` string (syarat FCM).
     *
     * @return array{notification: array{title: string, body: string}, data: array<string, string>}
     */
    public function toPush(object $notifiable): array
    {
        $presented = app(NotificationService::class)->present($this->payload());

        return [
            'notification' => ['title' => $presented['title'], 'body' => $presented['body']],
            'data' => [
                'notification_id' => (string) $this->id,
                'type' => $this->notificationType(),
                'resource_type' => (string) $presented['resource_type'],
                'resource_id' => (string) $presented['resource_id'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'title' => $this->title(),
            'body' => $this->body(),
            'resource' => $this->resource(),
            'link' => $this->link(),
        ];
    }

    public function failed(Throwable $exception): void
    {
        Log::channel($this->channelLog)->error(
            '['.class_basename($this).'] => FAILED => '.$this->traceId.' => failed : retry habis',
            ['trace_id' => $this->traceId, 'notification_id' => $this->id, 'error' => $exception->getMessage()]
        );
    }

    private function isActor(object $notifiable): bool
    {
        return $this->actorId !== null && (int) $notifiable->getKey() === $this->actorId;
    }

    private function isDeletedAccount(object $notifiable): bool
    {
        return method_exists($notifiable, 'trashed') && $notifiable->trashed();
    }
}
