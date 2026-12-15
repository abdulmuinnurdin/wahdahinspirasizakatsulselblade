# 03 — Contoh Input: Data Amil

**Prasyarat:** [01-data-master.md](01-data-master.md) dan [02-access.md](02-access.md) selesai.
**Login sebagai:** `test@example.com` / `password` (super-admin).
**Menu:** *Sidebar → Data → Amil*

Alur yang diuji: daftar Amil → buat membership → beri amanah → lengkapi data pribadi →
dokumen dan pengingat kedaluwarsa → akhiri amanah/membership.

## 1. Menambah Amil — klik **Tambah Amil**

### Langkah 1: Akun

| Isian | Nilai |
|---|---|
| Kode | AMIL-DEMO-001 |
| Nama Lengkap | Ahmad Demo |
| Email | ahmad.demo@example.com |
| Password | Demo12345! |
| Konfirmasi Password | Demo12345! |

### Langkah 2: Profil

| Isian | Nilai |
|---|---|
| Telepon | 081200000101 |
| Tempat Lahir | Makassar |
| Tanggal Lahir | 1990-05-10 |
| Tanggal Mulai | 2024-01-02 |

### Langkah 3: Role & Scope

| Isian | Nilai |
|---|---|
| Role | Admin Gerai |
| Access Level | Local (City/Outlet) |
| Unit Organisasi | Gerai Demo Panakkukang |

Klik **Simpan**.

**Hasil yang diharapkan:** Amil muncul di tabel dengan status **belum punya membership**.
Akun login `ahmad.demo@example.com` terbentuk. Verifikasi emailnya (lihat `00-README.md`).

Tambahkan Amil kedua untuk uji absensi dan cuti (Langkah 3 dikosongkan):

| Kode | Nama Lengkap | Email | Password | Telepon |
|---|---|---|---|---|
| AMIL-DEMO-002 | Siti Demo | siti.demo@example.com | Demo12345! | 081200000102 |

**Uji negatif:**

| Aksi | Pesan yang diharapkan |
|---|---|
| Kode `AMIL-DEMO-001` dipakai lagi | Kode sudah digunakan |
| Konfirmasi Password `Demo12345?` | Konfirmasi password tidak sama |
| Email `admin.gerai@example.com` (sudah dipakai di file 02) | Email sudah digunakan |

## 2. Membership — halaman **Edit** Ahmad Demo

1. Klik **Edit** pada Ahmad Demo.
2. Di ringkasan atas, klik **Buat Membership**.

**Hasil:** pesan *"Membership berhasil dibuat."* Status di tabel Amil menjadi **Aktif**.
Ulangi untuk Siti Demo.

**Uji negatif (lakukan sebelum langkah ini, atau pada Amil lain yang belum punya membership):**
tambah amanah → *"Amil harus memiliki membership aktif sebelum menambahkan amanah."*

## 3. Amanah — tab **Amanah Di WIZ**

| Amil | Unit Organisasi | Posisi | Mulai | Catatan |
|---|---|---|---|---|
| Ahmad Demo | Gerai Demo Panakkukang | Kepala Gerai Demo | 2024-01-02 | Amanah utama |
| Ahmad Demo | Kota Demo Makassar | Staf Gerai Demo | 2024-06-01 | Amanah tambahan |
| Siti Demo | Gerai Demo Panakkukang | Staf Gerai Demo | 2024-03-01 | — |

Lalu klik **Jadikan Utama** pada amanah *Gerai Demo Panakkukang* milik Ahmad Demo.

**Catat ID assignment** milik Ahmad Demo dan Siti Demo di Gerai Demo Panakkukang. ID ini
dipakai di file 07 (absensi).

> Tabel amanah saat ini **tidak menampilkan kolom ID**. Ambil ID lewat API
> `GET /api/v1/amils/{id amil}/assignments` (Postman, folder Amil → Assignments). Nilainya ada
> di `data[].id`. Jika database baru dan diisi sesuai urutan file ini, ID-nya biasanya 1
> (Ahmad, Gerai), 2 (Ahmad, Kota), dan 3 (Siti, Gerai).

**Uji negatif:**

| Aksi | Pesan yang diharapkan |
|---|---|
| Posisi *Kepala Wilayah Demo* di unit *Gerai Demo Panakkukang* | Position ini tidak eligible untuk level organisasi tujuan (BR-POS-04). |
| Amanah kedua untuk Ahmad Demo di *Gerai Demo Panakkukang* | Amil sudah punya assignment aktif di unit ini (BR-ASG-03). |
| Tanggal Mulai besok | Ditolak: tanggal mulai tidak boleh setelah hari ini |

## 4. Data Pribadi (tab-tab halaman Edit Ahmad Demo)

### Tab Alamat

| Jenis Alamat | Alamat | Kode Pos | Utama |
|---|---|---|---|
| KTP | Jl. Contoh Demo No. 1, Panakkukang, Makassar | 90231 | ✔ |
| Domisili | Jl. Contoh Demo No. 2, Tamalanrea, Makassar | 90245 | ✘ |

### Tab Keluarga

| Hubungan | Nama | Tanggal Lahir |
|---|---|---|
| Istri | Aisyah Demo | 1992-08-17 |
| Anak | Umar Demo | 2018-02-01 |

### Tab Pendidikan

| Tingkat Pendidikan | Institusi | Tahun Lulus |
|---|---|---|
| SMA/SMK | SMA Demo 1 Makassar | 2008 |
| S1 | Universitas Demo | 2012 |

**Uji negatif:** Tahun Lulus `1800` → ditolak (minimal 1900).

### Tab Sertifikasi & Pelatihan

**Sertifikasi** (untuk menguji pengingat kedaluwarsa, Kadaluarsa = **tepat 30 hari dari hari ini**):

| Nama Sertifikasi | Penerbit | Nomor Sertifikat | Tanggal Terbit | Kadaluarsa |
|---|---|---|---|---|
| Sertifikasi Amil Zakat Demo | Lembaga Sertifikasi Demo | SERT-DEMO-001 | 2024-02-01 | (hari ini + 30 hari) |

**Pelatihan:**

| Nama Pelatihan | Penyelenggara | Tanggal Mulai | Tanggal Selesai |
|---|---|---|---|
| Pelatihan Fundraising Demo | WIZ Demo | 2024-04-10 | 2024-04-12 |

**Uji negatif:** Tanggal Selesai `2024-04-01` (sebelum Tanggal Mulai) → ditolak.

**Uji pengingat kedaluwarsa:**

```bash
php artisan simpeg:expiry-reminder
```

**Hasil:** email pengingat ke Ahmad Demo dan email rekap ke admin HR tercatat di
`storage/logs/laravel.log` (queue worker harus berjalan). Menjalankan perintah ini dua kali
di hari yang sama **tidak** mengirim pengingat dobel.

### Tab Dokumen

| Jenis Dokumen | File |
|---|---|
| KTP | `contoh-ktp.pdf` (PDF berisi tulisan "CONTOH", ≤ 5 MB) |
| Foto | `contoh-foto.jpg` (gambar polos, ≤ 5 MB) |

Klik **Jadikan Avatar** pada dokumen Foto. **Hasil:** foto profil Amil berganti.

**Uji negatif:** unggah file `.docx` atau file > 5 MB → ditolak.

## 5. Kepegawaian (Employment) — lewat API

> Saat ini **belum ada form di halaman Amil** untuk kepegawaian. Uji lewat Postman
> (`postman/` → folder Amil → Employments). Ambil token dengan login super-admin lewat
> `POST /api/v1/auth/login`, lalu kirim sebagai `Authorization: Bearer {token}`.

`POST /api/v1/amils/{id Ahmad Demo}/employments`

```json
{
  "data": {
    "type": "amil-employments",
    "attributes": {
      "employment_type_id": 1,
      "starts_at": "2024-01-02",
      "contract_number": "KONTRAK-DEMO-001",
      "notes": "Contoh data kepegawaian"
    }
  }
}
```

`employment_type_id: 1` = **Tetap** dari seeder. **Uji negatif:** kirim ulang request yang
sama → *"Amil ini sudah punya employment aktif — akhiri dulu sebelum membuat yang baru
(BR-EMP-06)."*

## 6. Reset Password — tab **Profil**

| Isian | Nilai |
|---|---|
| Password Baru | Demo12345!baru |
| Konfirmasi Password | Demo12345!baru |

**Hasil:** Ahmad Demo harus login ulang dengan password baru. **Kembalikan** ke `Demo12345!`
supaya file berikutnya tetap berlaku.

## 7. Mengakhiri (lakukan paling akhir, setelah file 07)

> Langkah ini mencabut akses. Jalankan hanya setelah semua file lain selesai.

1. Tab **Amanah Di WIZ** → amanah *Kota Demo Makassar* milik Ahmad Demo → **Akhiri**,
   Alasan: `Rotasi tugas (contoh)`.
2. Di tabel Amil, Siti Demo → **Akhiri Membership** → konfirmasi.

**Hasil:** semua amanah Siti Demo berakhir, dan role serta scope user `siti.demo@example.com`
dicabut. Login sebagai Siti Demo tidak lagi melihat data apa pun. Riwayatnya terlihat di
*Administrasi → Audit Trail* (file 08).

**Selesai.** Lanjut ke [07-hr-cuti-dan-absensi.md](07-hr-cuti-dan-absensi.md).
