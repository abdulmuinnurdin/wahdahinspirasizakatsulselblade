<?php

namespace App\Http\Services;

use App\Models\User;
use App\Support\ApiFormat;
use App\Support\EncryptedId;
use App\Support\TraceId;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * Membaca & menandai Notifikasi milik user sendiri (docs/prd/feature/21-notification-locale-web-android.md),
 * dan merender payload Notifikasi (translation key + params, ADR-0002) jadi teks dalam
 * bahasa yang aktif saat ini.
 */
class NotificationService
{
    protected $headerLog = '[NotificationService] => ';

    protected $channelLog = 'frontend';

    public function list(User $user, bool $unreadOnly, int $size, int $page): LengthAwarePaginator
    {
        return $user->notifications()
            ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
            ->paginate($size, ['*'], 'page', $page);
    }

    public function unreadCount(User $user): int
    {
        return $user->unreadNotifications()->count();
    }

    /** Hanya Notifikasi milik $user; milik user lain → ModelNotFoundException (404), bukan 403. */
    public function markRead(User $user, string $notificationId): DatabaseNotification
    {
        $notification = $user->notifications()->whereKey($notificationId)->firstOrFail();
        $notification->markAsRead();

        return $notification;
    }

    /** Menandai semua Notifikasi user sudah dibaca, dan mengembalikan jumlah yang berubah. */
    public function markAllRead(User $user): int
    {
        $traceId = TraceId::current();

        $updated = $user->unreadNotifications()->update(['read_at' => now()]);

        Log::channel($this->channelLog)->info(
            $this->headerLog.'MARK_ALL_READ => '.$traceId.' => markAllRead : SUCCESS',
            ['trace_id' => $traceId, 'user_id' => $user->id, 'updated' => $updated]
        );

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $data  isi kolom `notifications.data`
     * @return array{title: string, body: string, resource_type: string|null, resource_id: int|string|null, url: string|null}
     */
    public function present(array $data): array
    {
        return [
            'title' => $this->translate($data['title'] ?? null),
            'body' => $this->translate($data['body'] ?? null),
            'resource_type' => $data['resource']['type'] ?? null,
            'resource_id' => $data['resource']['id'] ?? null,
            'url' => $this->url($data['link'] ?? null),
        ];
    }

    /**
     * Params berbentuk `['key' => ...]` ikut diterjemahkan (mis. label jenis sumber expiry
     * reminder), dan `['date' => 'Y-m-d']` diformat sesuai bahasa aktif (ApiFormat::date).
     */
    private function translate(?array $message): string
    {
        if ($message === null || ! isset($message['key'])) {
            return '';
        }

        $params = array_map(fn ($value) => match (true) {
            is_array($value) && isset($value['key']) => $this->translate($value),
            is_array($value) && array_key_exists('date', $value) => (string) ApiFormat::date($value['date']),
            default => $value,
        }, $message['params'] ?? []);

        return __($message['key'], $params);
    }

    /** Route yang sudah tidak ada (Notifikasi lama) → null, bukan exception. */
    private function url(?array $link): ?string
    {
        if ($link === null || ! Route::has($link['route'])) {
            return null;
        }

        $params = $link['params'] ?? [];

        foreach ($link['encrypted'] ?? [] as $name => $id) {
            $params[$name] = EncryptedId::encode($id);
        }

        return route($link['route'], $params);
    }
}
