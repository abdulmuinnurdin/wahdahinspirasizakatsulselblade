<?php

namespace App\Notifications\Channels;

use App\Contracts\PushGatewayContract;
use App\Exceptions\InvalidPushTokenException;
use App\Http\Services\DeviceTokenService;
use App\Models\DeviceToken\DeviceToken;
use App\Notifications\InAppNotification;
use App\Support\TraceId;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use LogicException;
use Throwable;

/**
 * Push ke setiap Perangkat Terdaftar milik notifiable (PRD 21 Q8, Q12, Q15).
 *
 * - Token yang ditolak permanen dihapus dan tidak di-retry.
 * - Gagal sementara hanya dilempar ulang (supaya queue me-retry) kalau TIDAK ADA token yang
 *   berhasil; kalau sebagian sudah terkirim, retry akan menggandakan Push di HP itu, jadi
 *   kegagalannya cukup dicatat.
 */
class PushChannel
{
    protected $headerLog = '[PushChannel] => ';

    protected $channelLog = 'api';

    public function __construct(protected PushGatewayContract $gateway) {}

    /**
     * Mengirim Push ke semua perangkat user. Token yang tidak valid dihapus; exception hanya
     * dilempar kalau tidak ada satu pun yang terkirim.
     */
    public function send(object $notifiable, Notification $notification): void
    {
        if (! $notification instanceof InAppNotification) {
            throw new LogicException($notification::class.' must extend InAppNotification to use PushChannel.');
        }

        TraceId::set($notification->traceId);
        $traceId = TraceId::current();

        $tokens = $notifiable->deviceTokens()->get();
        $message = $notification->toPush($notifiable);
        $sent = 0;
        $lastError = null;

        foreach ($tokens as $deviceToken) {
            $context = ['trace_id' => $traceId, 'notification_id' => $notification->id, 'user_id' => $notifiable->getKey(), 'token' => DeviceTokenService::mask($deviceToken->token)];

            try {
                $this->gateway->send($deviceToken->token, $message['notification'], $message['data']);
                $sent++;
                $deviceToken->forceFill(['last_used_at' => now()])->save();

                Log::channel($this->channelLog)->info($this->headerLog.'SEND => '.$traceId.' => send : SUCCESS', $context);
            } catch (InvalidPushTokenException $e) {
                DeviceToken::query()->whereKey($deviceToken->id)->delete();

                Log::channel($this->channelLog)->warning($this->headerLog.'SEND => '.$traceId.' => send : TOKEN_REMOVED', $context + ['error' => $e->getMessage()]);
            } catch (Throwable $e) {
                $lastError = $e;

                Log::channel($this->channelLog)->error($this->headerLog.'SEND => '.$traceId.' => send : FAILED', $context + ['error' => $e->getMessage()]);
            }
        }

        if ($lastError !== null && $sent === 0) {
            throw $lastError;
        }
    }
}
