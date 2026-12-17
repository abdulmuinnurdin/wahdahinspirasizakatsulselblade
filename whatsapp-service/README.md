# whatsapp-service

Microservice Node.js (Express + [whatsapp-web.js](https://wwebjs.dev)) pengirim notifikasi
WhatsApp untuk aplikasi Laravel ini (PRD 13 — WhatsApp Notification Infrastructure).
Laravel memanggilnya lewat `App\Http\Services\WhatsappWebJsGatewayService`.

> whatsapp-web.js adalah klien **tidak resmi** (BR-WA-01): tanpa SLA dan ada risiko nomor
> diblokir. Pakai **nomor dedicated khusus sistem**, bukan nomor pribadi staff (BR-WA-02).

## Endpoint

Semua endpoint wajib header `X-Service-Token: <WHATSAPP_SERVICE_TOKEN>`; tanpa token / token
salah → `401` (AC-WA-04). Header `X-Trace-Id` (opsional) ikut dicatat di log.

| Method | Path | Body | Response |
|---|---|---|---|
| `GET` | `/status` | – | `{"connected": true, "state": "CONNECTED"}` |
| `POST` | `/send-message` | `{"phone": "6281234567890", "message": "..."}` | `200 {"success": true, "message_id": "..."}` · `422` payload/nomor tidak valid atau tidak terdaftar di WA · `503` session terputus · `500` gagal kirim |

`phone` wajib format kanonik `62xxx` (digit saja) — Laravel sudah menormalisasi sebelum kirim.

## Menjalankan

Butuh Node.js >= 18 dan dependency Chromium untuk Puppeteer di server.

```bash
cd whatsapp-service
cp .env.example .env        # isi WHATSAPP_SERVICE_TOKEN (sama dengan .env Laravel)
npm install
npm start                   # pertama kali: scan QR yang muncul di terminal/log
npm test                    # test token & endpoint (tanpa whatsapp-web.js asli)
```

Di `.env` Laravel:

```
WHATSAPP_SERVICE_URL=http://127.0.0.1:3000
WHATSAPP_SERVICE_TOKEN=<token yang sama>
```

Cek dari Laravel: `php artisan tinker` →
`App\Models\User::find($id)->notify(new App\Notifications\WhatsappTestMessageNotification);`
(user harus punya profil Amil dengan nomor WhatsApp, dan queue worker berjalan).

## Production (Supervisor)

Contoh config: [`supervisor/whatsapp-service.conf.example`](supervisor/whatsapp-service.conf.example)
→ salin ke `/etc/supervisor/conf.d/`, sesuaikan path/user, lalu `supervisorctl reread && supervisorctl update`.
QR login tercetak di `stdout_logfile` Supervisor.

## Session & backup

- Session login tersimpan di `.wwebjs_auth/` (gitignored, BR-WA-09). **Backup manual** folder ini;
  kalau hilang harus scan ulang QR dari nol.
- Kalau session logout/putus, `GET /status` mengembalikan `connected: false`, Laravel gagal cepat
  dan menulis ke log `storage/logs/urgent/urgent.log` (BR-WA-07). Scan ulang QR dari log Supervisor.

## Belum diputuskan (lihat Open Questions PRD 13)

Penanggung jawab HP nomor dedicated (OQ-WA-01), spesifikasi server untuk headless Chromium
(OQ-WA-02), provisioning di `install-server.sh` (OQ-WA-03), fallback notifikasi saat disconnected
(OQ-WA-05), dan throttle pengiriman di sisi Node (OQ-WA-07).
