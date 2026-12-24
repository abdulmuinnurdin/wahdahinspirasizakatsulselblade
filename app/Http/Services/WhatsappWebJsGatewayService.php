<?php

namespace App\Http\Services;

use App\Contracts\WhatsappGatewayContract;
use App\Exceptions\WhatsappDisconnectedException;
use App\Exceptions\WhatsappGatewayException;
use App\Support\TraceId;
use App\Support\WhatsappNumber;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Implementasi WhatsappGatewayContract lewat microservice Node `whatsapp-service/`
 * (whatsapp-web.js, PRD 13 FR-WA-02). Semua panggilan HTTP dicatat ke channel `api`
 * (BR-WA-04), disertai shared secret header (BR-WA-08) dan X-Trace-Id.
 *
 * FR-WA-04: sebelum kirim, status koneksi dicek lewat `GET /status` (di-cache singkat,
 * config whatsapp.status_cache_ttl). Kalau disconnected → gagal cepat + log `urgent`
 * (BR-WA-07), tanpa memanggil `POST /send-message`. Microservice yang tidak bisa dihubungi
 * BUKAN "disconnected" — itu kegagalan transient yang di-retry queue, eskalasi urgent-nya
 * lewat failed() di Notification setelah retry habis.
 */
class WhatsappWebJsGatewayService implements WhatsappGatewayContract
{
    /** msd-laravel-caching §3: key global (bukan data per-user), satu session WA untuk sistem. */
    public const CACHE_KEY_STATUS = 'whatsapp:gateway:connected';

    protected $headerLog = '[WhatsappWebJsGatewayService] => ';

    protected $channelLog = 'api';

    /**
     * Mengirim pesan lewat microservice whatsapp-service. Melempar WhatsappGatewayException kalau
     * nomor tidak valid atau pengiriman gagal.
     */
    public function send(string $phoneNumber, string $message): void
    {
        $traceId = TraceId::current();
        $normalized = WhatsappNumber::normalize($phoneNumber);

        if ($normalized === null) {
            Log::channel($this->channelLog)->warning(
                $this->headerLog.'SEND => '.$traceId.' => normalizeNumber : INVALID',
                ['trace_id' => $traceId]
            );

            throw new WhatsappGatewayException('Invalid WhatsApp number.');
        }

        $this->ensureConnected($traceId);

        $endpoint = '/send-message';
        $startedAt = microtime(true);

        try {
            $response = $this->client($traceId)->post($endpoint, [
                'phone' => $normalized,
                'message' => $message,
            ]);
        } catch (ConnectionException $e) {
            $this->forgetStatusCache();

            Log::channel($this->channelLog)->error(
                $this->headerLog.'SEND => '.$traceId.' => requestSendMessage : UNREACHABLE',
                ['trace_id' => $traceId, 'endpoint' => $endpoint, 'duration_ms' => $this->elapsedMs($startedAt), 'error' => $e->getMessage()]
            );

            throw new WhatsappGatewayException('WhatsApp service unreachable: '.$e->getMessage(), previous: $e);
        }

        $context = [
            'trace_id' => $traceId,
            'endpoint' => $endpoint,
            'status' => $response->status(),
            'duration_ms' => $this->elapsedMs($startedAt),
        ];

        if ($response->failed()) {
            // Gagal kirim bisa berarti session baru saja putus — paksa cek status ulang
            // di percobaan berikutnya, jangan percaya cache "connected" yang lama.
            $this->forgetStatusCache();

            Log::channel($this->channelLog)->error(
                $this->headerLog.'SEND => '.$traceId.' => requestSendMessage : FAILED',
                $context + ['response' => $this->summarize($response)]
            );

            throw new WhatsappGatewayException('WhatsApp service responded with HTTP '.$response->status().'.');
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'SEND => '.$traceId.' => requestSendMessage : SUCCESS',
            $context
        );
    }

    /**
     * Status session dari `GET /status`, di-cache config('whatsapp.status_cache_ttl') detik.
     * Hanya hasil valid (true/false) yang di-cache; microservice tidak terjangkau → exception.
     *
     * @throws WhatsappGatewayException
     */
    public function isConnected(): bool
    {
        $cached = Cache::get(self::CACHE_KEY_STATUS);

        if (is_bool($cached)) {
            return $cached;
        }

        $connected = $this->fetchStatus(TraceId::current());
        Cache::put(self::CACHE_KEY_STATUS, $connected, (int) config('whatsapp.status_cache_ttl'));

        return $connected;
    }

    public function forgetStatusCache(): void
    {
        Cache::forget(self::CACHE_KEY_STATUS);
    }

    /** Melempar WhatsappDisconnectedException kalau session WhatsApp terputus. */
    private function ensureConnected(string $traceId): void
    {
        if ($this->isConnected()) {
            return;
        }

        Log::channel($this->channelLog)->error(
            $this->headerLog.'SEND => '.$traceId.' => ensureConnected : DISCONNECTED',
            ['trace_id' => $traceId, 'endpoint' => '/status']
        );

        // BR-WA-07: tidak bisa self-recover (perlu scan ulang QR) → eskalasi langsung.
        Log::channel('urgent')->error(
            $this->headerLog.'SEND => '.$traceId.' => ensureConnected : session WhatsApp terputus, scan ulang QR',
            ['trace_id' => $traceId, 'source' => 'api', 'detail' => 'Lihat channel api untuk detail lengkap']
        );

        throw new WhatsappDisconnectedException('WhatsApp session is disconnected.');
    }

    /** Menanyakan status session ke whatsapp-service tanpa cache. */
    private function fetchStatus(string $traceId): bool
    {
        $endpoint = '/status';
        $startedAt = microtime(true);

        try {
            $response = $this->client($traceId)->get($endpoint);
        } catch (ConnectionException $e) {
            Log::channel($this->channelLog)->error(
                $this->headerLog.'STATUS => '.$traceId.' => requestStatus : UNREACHABLE',
                ['trace_id' => $traceId, 'endpoint' => $endpoint, 'duration_ms' => $this->elapsedMs($startedAt), 'error' => $e->getMessage()]
            );

            throw new WhatsappGatewayException('WhatsApp service unreachable: '.$e->getMessage(), previous: $e);
        }

        $connected = $response->json('connected');
        $context = ['trace_id' => $traceId, 'endpoint' => $endpoint, 'status' => $response->status(), 'duration_ms' => $this->elapsedMs($startedAt)];

        if ($response->failed() || ! is_bool($connected)) {
            Log::channel($this->channelLog)->error(
                $this->headerLog.'STATUS => '.$traceId.' => requestStatus : FAILED',
                $context + ['response' => $this->summarize($response)]
            );

            throw new WhatsappGatewayException('WhatsApp status check failed with HTTP '.$response->status().'.');
        }

        Log::channel($this->channelLog)->info(
            $this->headerLog.'STATUS => '.$traceId.' => requestStatus : SUCCESS',
            $context + ['connected' => $connected]
        );

        return $connected;
    }

    /** HTTP client ke whatsapp-service, lengkap dengan token, trace ID, dan timeout dari config. */
    private function client(string $traceId): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('whatsapp.service_url'), '/'))
            ->acceptJson()
            ->asJson()
            ->timeout((int) config('whatsapp.timeout'))
            ->connectTimeout((int) config('whatsapp.connect_timeout'))
            ->withHeaders([
                'X-Service-Token' => (string) config('whatsapp.service_token'),
                'X-Trace-Id' => $traceId,
            ]);
    }

    /** Ringkas body response untuk log — jangan simpan payload panjang mentah. */
    private function summarize(Response $response): string
    {
        return mb_substr($response->body(), 0, 500);
    }

    private function elapsedMs(float $startedAt): int
    {
        return (int) round((microtime(true) - $startedAt) * 1000);
    }
}
