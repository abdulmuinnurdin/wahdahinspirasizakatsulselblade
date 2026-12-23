# Contoh Input — Data Uji Alur Aplikasi

Folder ini berisi **satu file contoh input untuk setiap sistem/modul**. Jika diisi **berurutan
dari file 01 sampai 09** di database baru, semua alur utama aplikasi bisa berjalan: master
data, hak akses, Amil, Donatur, Mustahik, Program dan SPP dengan approval berjenjang, HR, serta Penghimpunan.

Dokumen ini adalah bagian C dari `docs/prd/PRD-dokumentasi-aplikasi.md`. Data yang sama
dipakai untuk screenshot tutorial.

> **Semua data di sini fiktif.** Jangan mengganti dengan data asli donatur, mustahik, atau Amil.
> Password demo hanya untuk lokal/staging, **jangan dipakai di produksi**.

## 1. Urutan Pengisian

```mermaid
flowchart TD
    S[Seeder: migrate --seed] --> M[01 Data Master]
    M --> A[02 Access: Role, User, Scope]
    A --> AM[03 Data Amil]
    A --> D[04 Data Donatur]
    A --> MU[05 Data Mustahik]
    A --> P[06 Program dan SPP]
    AM --> HR[07 HR: Cuti dan Absensi]
    A --> L[08 Login, Profil, Audit]
    P --> PH[09 Penghimpunan]
    D --> PH
```

| File | Sistem | Wajib selesai dulu |
|---|---|---|
| [01-data-master.md](01-data-master.md) | Wilayah, Unit Organisasi, Jabatan, data acuan | Seeder |
| [02-access.md](02-access.md) | Role, User, Hak Akses (scope) | 01 |
| [03-data-amil.md](03-data-amil.md) | Amil, membership, amanah, data pribadi, dokumen | 01, 02 |
| [04-data-donatur.md](04-data-donatur.md) | Donatur, upload foto, status | 01, 02 |
| [05-data-mustahik.md](05-data-mustahik.md) | Mustahik, upload foto, status | 01, 02 |
| [06-program-dan-spp.md](06-program-dan-spp.md) | Goals Tahunan, Program, Campaign, SPP (setuju, tolak, cair) | 01, 02 |
| [07-hr-cuti-dan-absensi.md](07-hr-cuti-dan-absensi.md) | Jenis Cuti, Pengajuan Cuti, Absensi | 01, 02, 03 |
| [08-login-profil-dan-audit.md](08-login-profil-dan-audit.md) | Login, 2FA, profil, bahasa, Audit Trail | 02 |
| [09-penghimpunan.md](09-penghimpunan.md) | Transaksi Program, Pengajuan Batal, Verifikasi Keuangan, Pundi Sedekah & Kotak Amal, Jadwal Penjemputan | 01–04, 06 |

## 2. Persiapan Environment

```bash
php artisan migrate:fresh --seed   # HANYA di lokal/staging: menghapus semua data
npm run build                      # atau npm run dev
php artisan serve
php artisan queue:work             # wajib: email verifikasi & notifikasi lewat queue
php artisan schedule:work          # opsional: sinkronisasi approval SPP tiap 15 menit
```

Seeder sudah mengisi:

| Data | Isi |
|---|---|
| Access Level | All Organization, Country, Province, Local (City/Outlet) |
| Role | `super-admin` (semua permission) |
| Tingkat Pendidikan | SD, SMP, SMA/SMK, D3, S1, S2, S3 |
| Jenis Dokumen | KTP, Kartu Keluarga, Ijazah, Sertifikat Pelatihan, Kontrak Kerja, Foto |
| Jenis Hubungan Kerja | Tetap, Kontrak, Magang/Honorer |
| Kategori Asnaf | Fakir, Miskin, Amil, Muallaf, Riqab, Gharimin, Fisabilillah, Ibnu Sabil |
| User super-admin | `test@example.com` / `password`, scope **All Organization** |

### Verifikasi email user baru

User baru wajib verifikasi email sebelum bisa membuka menu. Di lokal, `MAIL_MAILER=log`, jadi
email tidak benar-benar dikirim:

1. Pastikan `php artisan queue:work` berjalan.
2. Buka `storage/logs/laravel.log`, lalu cari tautan `/email/verify/...` milik user tersebut.
3. Buka tautan itu di browser **saat sedang login sebagai user tersebut**.

Jalan pintas khusus lokal:
`php artisan tinker` → `App\Models\User::where('email','x@example.com')->first()->markEmailAsVerified();`

## 3. Daftar Akun Demo

Semua akun memakai password **`Demo12345!`**. Akun dibuat di file 02 (dan 03 untuk Amil).

| Email | Nama | Role | Scope (Access Level → Unit) | Dipakai untuk |
|---|---|---|---|---|
| `test@example.com` (password `password`) | Test User | super-admin | All Organization | Menyiapkan semua data |
| `admin.gerai@example.com` | Admin Gerai Demo | Admin Gerai | Local → Outlet Demo Panakkukang | Donatur, Mustahik |
| `staf.program@example.com` | Staf Program Demo | Staf Program | Local → Outlet Demo Panakkukang | Program, Campaign, mengajukan SPP |
| `approver.gerai@example.com` | Approver Gerai Demo | Approver SPP | Local → Outlet Demo Panakkukang | Approval SPP tahap 1 |
| `approver.kota@example.com` | Approver Kota Demo | Approver SPP | Local → Kota Demo Makassar | Approval SPP tahap 2 |
| `approver.wilayah1@example.com` | Approver Wilayah Satu Demo | Approver SPP | Province → Wilayah Demo Sulsel | Approval SPP tahap 3 |
| `approver.wilayah2@example.com` | Approver Wilayah Dua Demo | Approver SPP | Province → Wilayah Demo Sulsel | Approval SPP tahap 3 (uji unanimous) |
| `keuangan@example.com` | Keuangan Demo | keuangan | Province → Wilayah Demo Sulsel | Menandai SPP dicairkan |
| `admin.hr@example.com` | Admin HR Demo | Admin HR | Province → Wilayah Demo Sulsel | Jenis cuti, approval cuti, absensi |
| `ahmad.demo@example.com` | Ahmad Demo | (Amil) Admin Gerai | Local → Outlet Demo Panakkukang | Amil contoh |

## 4. Aturan Data Dummy

| Jenis | Pola |
|---|---|
| Nama orang | Mengandung kata **Demo**, misalnya *Ahmad Demo* |
| Email | `...@example.com` |
| NIK / No. KK | `7371000000000001`, `7371000000000002`, dst |
| NPWP | `00.000.000.0-000.001` |
| No. HP | `081200000001`, `081200000002`, dst |
| Alamat | Jalan fiktif, misalnya *Jl. Contoh Demo No. 1* |
| File upload | Gambar polos atau PDF berisi tulisan "CONTOH" (bukan foto KTP/KK asli) |

## 5. Cara Membaca Setiap File

- **Login sebagai**: akun yang dipakai pada langkah itu.
- **Tabel Isian | Nilai**: isi persis sesuai label di layar.
- **Hasil yang diharapkan**: yang harus terlihat setelah klik Simpan.
- **Uji negatif**: input yang sengaja salah, beserta pesan error yang harus muncul.

Kode yang terisi otomatis (misalnya **Kode** di Data Master, `PRG-000001`, `SPP-000001`)
boleh dibiarkan. Nilai di file ini adalah contoh. Jika aplikasi memberi kode berbeda, pakai
kode dari aplikasi.
