<?php

namespace App\Notifications;

/**
 * Pesan uji koneksi gateway WhatsApp (infrastruktur PRD 13, bukan use case bisnis) — dipakai
 * test dan untuk verifikasi manual setelah scan QR, mis. lewat tinker:
 * `User::find($id)->notify(new WhatsappTestMessageNotification)`.
 */
class WhatsappTestMessageNotification extends WhatsappNotification
{
    protected $headerLog = '[WhatsappTestMessageNotification] => ';

    public function toWhatsapp(object $notifiable): string
    {
        return __('notification.whatsapp.test_message', ['app' => config('app.name')]);
    }
}
