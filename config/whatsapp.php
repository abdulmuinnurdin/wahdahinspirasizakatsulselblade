<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp Gateway (microservice whatsapp-web.js)
    |--------------------------------------------------------------------------
    |
    | Dipakai App\Http\Services\WhatsappWebJsGatewayService untuk memanggil
    | microservice Node di folder `whatsapp-service/` (PRD 13). Laravel dan Node
    | berjalan di server yang sama, jadi default base URL localhost.
    |
    | - service_url / service_token: alamat microservice dan shared secret
    |   (BR-WA-08), WAJIB sama dengan WHATSAPP_SERVICE_TOKEN di sisi Node.
    | - timeout / connect_timeout: batas tunggu HTTP (detik). Kirim pesan lewat
    |   whatsapp-web.js bisa beberapa detik, jangan terlalu kecil.
    | - status_cache_ttl: umur cache hasil `GET /status` (detik, FR-WA-04) supaya
    |   status tidak dicek ulang di setiap pesan. Pendek: status bisa berubah
    |   kapan saja (session logout), dan kegagalan kirim juga menghapus cache ini.
    |
    */

    'service_url' => env('WHATSAPP_SERVICE_URL', 'http://127.0.0.1:3000'),

    'service_token' => env('WHATSAPP_SERVICE_TOKEN'),

    'timeout' => (int) env('WHATSAPP_SERVICE_TIMEOUT', 20),

    'connect_timeout' => (int) env('WHATSAPP_SERVICE_CONNECT_TIMEOUT', 5),

    'status_cache_ttl' => (int) env('WHATSAPP_STATUS_CACHE_TTL', 30),

];
