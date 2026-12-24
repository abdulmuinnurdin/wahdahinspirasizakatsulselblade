<?php

namespace App\Notifications;

use App\Support\TraceId;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Log;

/**
 * Link verifikasi email (OQ-LGN-03, docs/prd/Fix/PRD-Login.md). Extend VerifyEmail bawaan
 * supaya signed URL (verificationUrl()) tetap memakai logic framework, hanya tampilan
 * email dan antrian yang disesuaikan proyek.
 *
 * Bukan notifikasi kritis seperti OTP (user bisa minta kirim ulang dari halaman
 * verification.notice), jadi tidak eskalasi ke channel `urgent` — cukup log di `queue`.
 */
class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable;

    protected $headerLog = '[VerifyEmailNotification] => ';

    protected $channelLog = 'queue';

    public int $tries = 3;

    public function __construct()
    {
        // Dipicu dari model event User (created/updated) yang bisa berada di dalam
        // transaction — jangan kirim sebelum user benar-benar ter-commit.
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [10, 30, 60];
    }

    /** Email berisi link verifikasi beserta masa berlakunya. */
    public function toMail($notifiable): MailMessage
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->info(
            $this->headerLog.'TOMAIL => '.$traceId.' => dispatchMail : RUN',
            ['trace_id' => $traceId, 'notifiable_id' => $notifiable->id]
        );

        return (new MailMessage)
            ->subject(__('auth.verify_email.email_subject'))
            ->view('emails.auth.verify-email', [
                'url' => $this->verificationUrl($notifiable),
                'user' => $notifiable,
                'expireMinutes' => config('auth.verification.expire', 60),
            ]);
    }

    public function failed(\Throwable $exception): void
    {
        $traceId = TraceId::current();

        Log::channel($this->channelLog)->error(
            $this->headerLog.'FAILED => '.$traceId.' => failed : retry habis',
            ['trace_id' => $traceId, 'error' => $exception->getMessage()]
        );
    }
}
