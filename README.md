# Wahdah Inspirasi Zakat (Portal)

Portal pengelolaan zakat: Amil, Donatur, Mustahik, Program penyaluran, Penghimpunan, dan Audit Trail, berjenjang per Organization Unit (Global → Negara → Provinsi → Kota → Gerai).

Dokumen ini untuk programmer yang baru memegang aplikasi. Arti istilah seperti Amil, SPP, dan Pundi Sedekah ada di [GLOSSARY.md](GLOSSARY.md).

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | PHP 8.3+, Laravel 13, MySQL |
| Halaman admin | Blade + JavaScript yang memanggil API internal `/api/v1` |
| API | JSON:API 1.1, token Sanctum |
| Hak akses | `spatie/laravel-permission` (role/permission) + access scope per unit |
| Real-time | Laravel Reverb (opsional) |
| WhatsApp | Microservice Node.js di [whatsapp-service/](whatsapp-service/README.md) (opsional) |
| PDF / Excel | `barryvdh/laravel-dompdf`, `maatwebsite/excel` |

## Menjalankan di lokal

Butuh PHP 8.3+ (dengan ekstensi GD), Composer, Node.js, dan MySQL.

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Isi di `.env` sebelum lanjut:

- `DB_*`: buat dulu database kosongnya.
- `AUDIT_HASH_KEY`: buat dengan `php -r "echo bin2hex(random_bytes(32));"`. Jangan diganti setelah dipakai, karena hash email lama tidak akan cocok lagi.
- `BROADCAST_CONNECTION=log` kalau tidak menjalankan Reverb.

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
composer dev
```

`composer dev` menjalankan web server, queue worker, dan Vite sekaligus. Buka <http://localhost:8000>.

Seeder membuat akun `test@example.com` dengan role `super-admin`. Password-nya ada di `database/factories/UserFactory.php`. Akun ini hanya untuk lokal: **hapus atau ganti di server**.

Untuk mengisi data uji semua modul secara berurutan, ikuti [docs/contoh-input/](docs/contoh-input/00-README.md).

## Proses yang harus berjalan

| Proses | Perintah | Kalau mati |
|---|---|---|
| Queue worker | `php artisan queue:work` | Email verifikasi, OTP, dan Notifikasi tidak terkirim |
| Scheduler | `php artisan schedule:work` (lokal), cron `schedule:run` tiap menit (server) | Tugas terjadwal di bawah tidak jalan |
| Reverb (opsional) | `php artisan reverb:start` | Lonceng Notifikasi baru berubah setelah halaman dimuat ulang |
| whatsapp-service (opsional) | Lihat [README-nya](whatsapp-service/README.md) | Pesan WhatsApp gagal terkirim |

Jadwalnya didefinisikan di [routes/console.php](routes/console.php):

| Command | Waktu | Fungsi |
|---|---|---|
| `simpeg:expiry-reminder` | Harian | Reminder data yang kedaluwarsa 30 hari lagi |
| `program:sync-disbursement-approvals` | 15 menit | Mengganti approver SPP yang kehilangan hak |
| `penghimpunan:pickup-morning-digest` | Harian, `config/pickup-digest.php` | Ringkasan pagi Petugas Penjemputan |
| `audit:archive` | 02:30 | Memindahkan log lama ke tabel arsip |
| `notifications:prune` | Harian | Menghapus Notifikasi yang lewat masa simpan |
| `idempotency:prune`, `cache:prune-expired` | Tiap jam | Membersihkan data kedaluwarsa |

## Alur kode

```
Halaman Blade ──► JavaScript ──► /api/v1 ──► FormRequest ──► Controller ──► Service ──► Model
                                             (validasi)      (Policy)       (logika)
                                                                 ▼
                                                      Serializer (JSON:API)
```

| Folder | Isi |
|---|---|
| `app/Http/Controllers/Api/V1` | Endpoint API: cek Policy, panggil service, bentuk response |
| `app/Http/Controllers/*` lainnya | Halaman Blade, dikelompokkan per menu sidebar |
| `app/Http/Requests` | Validasi input |
| `app/Http/Services` | **Logika bisnis**: transaction, Audit Trail, notifikasi |
| `app/JsonApi` | Bentuk response JSON:API |
| `app/Policies` | Siapa boleh apa: permission + access scope unit |
| `app/Notifications`, `app/Exports`, `app/Console/Commands` | Notifikasi, export Excel, tugas terjadwal |
| `app/Support` | Fungsi bantu: format tanggal/rupiah, retry transaction, trace ID |
| `resources/lang/{id,en}` | Semua teks tampilan. Jangan tulis teks langsung di Blade |
| `config/*.php` | Batas, ukuran halaman, dan masa simpan. Jangan hardcode di kode |

## Aturan yang wajib diketahui sebelum mengubah kode

- **Hak akses ada dua lapis.** Role/permission menentukan boleh melakukan apa, access scope (`user_accesses`) menentukan data unit mana yang terlihat. Keduanya dicek di Policy.
- **Transaksi Penghimpunan tidak pernah diedit atau dihapus.** Koreksi lewat Pengajuan Batal lalu catat ulang ([ADR 0003](docs/adr/0003-transaksi-penghimpunan-tidak-diedit-dan-tidak-dihapus.md)).
- **User hanya di-soft delete**, dan emailnya tidak bisa dipakai lagi ([ADR 0001](docs/adr/0001-user-soft-delete-email-permanen.md)).
- **Notifikasi disimpan sebagai translation key**, bukan teks jadi ([ADR 0002](docs/adr/0002-notifikasi-disimpan-sebagai-translation-key.md)).
- **Perubahan data sensitif wajib menulis Audit Trail** di transaction yang sama (`AuditService` di dalam `TransactionRetry::run()`).
- **NIK, nomor KK, dan nomor telepon tertentu terenkripsi** dengan `APP_KEY`. Kalau `APP_KEY` hilang atau diganti, datanya tidak bisa dibaca lagi. Backup kunci ini.
- **Endpoint create memakai header `Idempotency-Key`** supaya request yang diulang tidak membuat data ganda.

## Konvensi komentar

- Setiap class punya docblock singkat: untuk apa class itu ada.
- Method yang tidak jelas dari namanya punya docblock 1–3 baris: tujuan, efek samping, dan kapan ditolak.
- Kode seperti `BR-PHM-14` atau `FR-ACT-02` merujuk ke aturan di PRD (`docs/prd/`). PRD tidak ikut di repo, jadi minta ke pemilik proyek.

## Test dan code style

```bash
php artisan test                               # seluruh test (SQLite in-memory)
php artisan test tests/Feature/Penghimpunan    # satu folder
php vendor/bin/pint path/ke/File.php           # rapikan file yang diubah
```

Jangan menjalankan Pint pada `public/`, karena berisi file pihak ketiga.

## Dokumen lain

| Dokumen | Isi |
|---|---|
| [GLOSSARY.md](GLOSSARY.md) | Arti istilah domain |
| [docs/adr/](docs/adr/) | Keputusan desain dan alasannya |
| [docs/contoh-input/](docs/contoh-input/00-README.md) | Data uji dan urutan pengisiannya |
| [postman/](postman/) | Koleksi Postman dan ringkasan API |
| [resources/tutorial/](resources/tutorial/) | Tutorial pengguna (menu Tutorial di aplikasi) |
| [.claude/skills/](.claude/skills/) | Standar koding proyek per topik |
