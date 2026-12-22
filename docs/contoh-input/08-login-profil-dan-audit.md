# 08 — Contoh Input: Login, 2FA, Profil, dan Audit Trail

**Prasyarat:** [02-access.md](02-access.md) selesai. Untuk bagian Audit Trail, file 03–07
sebaiknya sudah dijalankan supaya ada riwayat yang bisa diperiksa.

## 1. Login dan Lupa Password

| Langkah | Isian | Nilai | Hasil yang diharapkan |
|---|---|---|---|
| Login benar | Alamat Email / Password | `admin.gerai@example.com` / `Demo12345!` | Masuk ke **Dasbor** |
| Login salah | Password | `salah123` | *Email atau password tidak sesuai dengan data kami* |
| Brute force | Password salah 6× dalam 1 menit | — | *Terlalu banyak percobaan login. Coba lagi dalam ... detik* |
| Lupa Password | Email | `admin.gerai@example.com` | Tautan reset tercatat di `storage/logs/laravel.log` (lokal). Ganti ke `Demo12345!baru`, login, lalu kembalikan ke `Demo12345!` |

## 2. Profil dan Bahasa

**Login sebagai:** `admin.gerai@example.com`. **Menu:** ikon orang → **Profile**.

| Bagian | Isian | Nilai | Hasil yang diharapkan |
|---|---|---|---|
| Foto Profil | File | `contoh-foto.jpg` (≤ 2 MB) | Foto di navbar berganti |
| Data Profile | Nama | Admin Gerai Demo Satu | Nama di navbar berganti |
| Preferensi Bahasa | Bahasa | English | Menu tampil dalam English. Setelah logout/login tetap English |
| Preferensi Bahasa | Bahasa | Bahasa Indonesia | Kembali ke Indonesia |

**Uji email:** ubah Email menjadi `admin.gerai2@example.com`. **Hasil:** diminta verifikasi
email ulang. Kembalikan ke `admin.gerai@example.com` setelah selesai, lalu verifikasi lagi.

## 3. Verifikasi Dua Langkah (2FA)

**Login sebagai:** `approver.gerai@example.com`. **Menu:** **Profile → Verifikasi Dua Langkah (2FA)**.

### 3.1 Via Email
1. Klik **Aktifkan via Email**.
2. Ambil kode 6 digit dari `storage/logs/laravel.log` (lokal, queue worker harus berjalan).
3. Isi **Masukkan kode untuk konfirmasi** → **Konfirmasi & Aktifkan**.
4. **Salin Recovery Codes** ke catatan uji, misalnya ke file scratch. Jangan di-commit.

### 3.2 Login dengan 2FA
1. Logout, lalu login lagi sebagai `approver.gerai@example.com`.
2. Halaman **Verifikasi Dua Langkah** muncul → isi kode dari log → **Login**.
3. Logout. Login lagi, klik **Gunakan recovery code**, lalu isi satu recovery code.
4. Coba recovery code yang **sama** sekali lagi → ditolak (sekali pakai).

### 3.3 Via Aplikasi Authenticator (opsional)
Gunakan akun `keuangan@example.com`. Scan QR dengan Google Authenticator di HP uji.

## 4. Audit Trail

**Login sebagai:** `test@example.com`. **Menu:** *Administrasi → Audit Trail*.

| Cari / Filter event | Yang harus ditemukan | Asal (file) |
|---|---|---|
| `amil.created` | Ahmad Demo, Siti Demo | 03 |
| `amil.password_reset` | Reset password Ahmad Demo | 03 |
| `donatur.updated` | Budi Demo. Detail: No. HP `081200000201` → `081200000203` | 04 |
| `donatur.status_changed` | PT Contoh Demo Abadi (Nonaktif → Aktif → Diblokir) | 04 |
| `mustahik.created` | Fatimah Demo, Rahmat Demo | 05 |
| `program.created` | `PRG-000001`, `PRG-000002` | 06 |
| `program_disbursement.created` | `SPP-000001`, `SPP-000002` | 06 |
| `program_disbursement.tier_skipped` | SPP-000001 melewati tahap Nasional dan Pusat | 06 |
| `program_disbursement.disbursed` | SPP-000001 | 06 |
| `role.created` | Admin Gerai, Staf Program, Approver SPP, Admin HR | 02 |
| `role.permissions.updated` | Setiap role yang permission-nya diubah. Detail: permission yang ditambah dan dicabut | 02 |

**Uji data sensitif:** buka **Detail** `donatur.created` Budi Demo. NIK/NPWP tampil sebagai
teks terenkripsi (ciphertext), **bukan** `7371000000000201`. Password dan token tidak pernah
tercatat.

**Uji append-only:** tidak ada tombol Edit atau Hapus di Audit Trail.

## 5. Tutorial

1. Klik ikon **buku** di navbar (setelah ikon fullscreen). Tutorial terbuka di tab baru.
2. Pilih bab **Data Master**, lalu klik **Download PDF**. **Hasil:** file
   `tutorial-data-master.pdf` terunduh.

**Selesai.** Semua alur utama sudah diuji. Jalankan [03-data-amil.md](03-data-amil.md)
bagian 7 jika belum.
