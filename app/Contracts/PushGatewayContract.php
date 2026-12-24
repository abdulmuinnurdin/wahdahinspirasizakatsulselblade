<?php

namespace App\Contracts;

use App\Exceptions\InvalidPushTokenException;
use App\Exceptions\PushGatewayException;

/**
 * Pengirim Push ke Perangkat Terdaftar (docs/prd/feature/21-notification-locale-web-android.md).
 * Implementasi: FcmPushGatewayService (FCM) atau NullPushGatewayService (lokal/test),
 * dipilih lewat config('notification.push.driver').
 */
interface PushGatewayContract
{
    /**
     * @param  array{title: string, body: string}  $notification  teks sudah dalam bahasa penerima
     * @param  array<string, string>  $data  dipakai aplikasi Android untuk membuka layar yang tepat
     *
     * @throws InvalidPushTokenException token tidak berlaku lagi (hapus dari device_tokens)
     * @throws PushGatewayException gagal sementara (boleh di-retry)
     */
    public function send(string $token, array $notification, array $data): void;
}
