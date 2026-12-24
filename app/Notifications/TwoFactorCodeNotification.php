<?php

namespace App\Notifications;

use App\Support\TraceId;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;

/**
 * tries/backoff lebih pendek dari pola notifikasi non-blocking lain di project ini
 * (msd-laravel-notification biasanya 3/[10,30,60]) — user menunggu di depan layar
 * "masukkan kode" saat notifikasi ini dikirim, delay retry itu sendiri sudah jadi
 * kegagalan dari sudut pandang user. Tombol "kirim ulang kode" di challenge screen
 * adalah jalur recovery utama; retry/backoff di sini cuma safety net.
 */
class TwoFactorCodeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected $headerLog = '[TwoFactorCodeNotification] => ';

    protected $channelLog = 'queue';

    public int $tries = 2;

    public function __construct(public string $code) {}

    public function backoff(): array
    {
        return [5, 15];
    }

    public function via($notifiable): array
    {
        return ['mail'];
    }

    /** Email berisi kode OTP beserta masa berlakunya. */
    public function toMail($notifiable): MailMessage
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'TOMAIL => '.$traceId.' => dispatchMail : RUN',
            ['trace_id' => $traceId, 'notifiable_id' => $notifiable->id]
        );

        return (new MailMessage)
            ->subject(__('auth.two_factor.email_subject'))
            ->view('emails.auth.two-factor-code', [
                'code' => $this->code,
                'expireMinutes' => config('two-factor.challenge_ttl_minutes'),
            ]);
    }

    /** Dipanggil queue setelah semua percobaan gagal. Dieskalasi ke channel log `urgent`. */
    public function failed(\Throwable $exception): void
    {
        $traceId = TraceId::current();

        // Eskalasi urgent hanya setelah KEDUA percobaan gagal — bukan di percobaan pertama
        // (hindari alert-fatigue untuk blip transient), tapi "OTP gagal terkirim = user
        // tidak bisa lanjut proses" tetap masuk kriteria urgent sesuai msd-laravel-logging §3.
        Log::channel('urgent')->error(
            $this->headerLog.'FAILED => '.$traceId.' => failed : retry habis',
            ['trace_id' => $traceId, 'error' => $exception->getMessage()]
        );
    }
}
