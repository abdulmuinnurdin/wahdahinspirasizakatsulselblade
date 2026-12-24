<?php

namespace App\Contracts;

use App\Exceptions\WhatsappGatewayException;

/**
 * FR-WA-01 (docs/prd/feature/13-whatsapp-notification-infrastructure.md): kontrak pengiriman
 * pesan WhatsApp. Notification/Channel HANYA bergantung ke kontrak ini, supaya provider
 * (saat ini whatsapp-web.js self-hosted, BR-WA-01) bisa diganti tanpa mengubah
 * Notification class mana pun. Binding ada di AppServiceProvider::register().
 */
interface WhatsappGatewayContract
{
    /**
     * @param  string  $phoneNumber  Nomor tujuan (08xxx/62xxx/+62xxx, dinormalisasi ke 62xxx).
     *
     * @throws WhatsappGatewayException Kalau pesan gagal terkirim (termasuk session disconnected).
     */
    public function send(string $phoneNumber, string $message): void;
}
