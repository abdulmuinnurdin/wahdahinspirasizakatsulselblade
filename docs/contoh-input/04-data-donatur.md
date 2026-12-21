# 04 — Contoh Input: Data Donatur

**Prasyarat:** [01-data-master.md](01-data-master.md) dan [02-access.md](02-access.md) selesai.
**Login sebagai:** `admin.gerai@example.com` / `Demo12345!` (Admin Gerai, scope Gerai Demo Panakkukang).
**Menu:** *Sidebar → Data → Donatur*

Alur yang diuji: tambah donatur (5 langkah) → upload foto → edit → ubah status → cek scope.

## 1. Donatur Individu — klik **Add Donatur**

### Langkah 1: Data Utama

| Isian | Nilai |
|---|---|
| Jenis Donatur | Individu |
| Kategori Donatur | ✔ Zakat, ✔ Infaq Tidak Terikat |
| Nama | Budi Demo |
| Alamat | Jl. Contoh Demo No. 10, Panakkukang, Makassar |
| No. HP | 081200000201 |
| Email | budi.demo@example.com |

### Langkah 2: Data Lokasi

| Isian | Nilai |
|---|---|
| Negara | Indonesia |
| Provinsi | Sulawesi Selatan |
| Kota | Makassar |
| Gerai | Outlet Demo Panakkukang |

### Langkah 3: Data Identitas

| Isian | Nilai |
|---|---|
| Latitude | -5.1477 |
| Longitude | 119.4327 |
| Jenis Kelamin | Laki-laki |
| Tempat Lahir | Makassar |
| Tanggal Lahir | 1985-03-21 |
| NIK | 7371000000000201 |
| NPWP | 00.000.000.0-000.201 |
| NPWZ | NPWZ-DEMO-0201 |
| Sumber Informasi WIZ | Media sosial |

### Langkah 4: Data Pekerjaan

| Isian | Nilai |
|---|---|
| Pekerjaan | Wiraswasta |
| Nama Perusahaan | Toko Demo Sejahtera |
| Jabatan | Pemilik |
| Bidang Usaha | Perdagangan |
| Penghasilan | 8000000 |
| Pendidikan | S1 |

### Langkah 5: Data Upload

1. Klik **Simpan**.
2. **Hasil:** pesan berhasil, **Kode Donatur** terisi otomatis, status **Aktif**.
3. Unggah:

| Foto | File contoh |
|---|---|
| Foto Rumah/Lokasi | `contoh-rumah.jpg` (gambar polos, ≤ 2 MB) |
| Foto KTP | `contoh-ktp.pdf` (PDF tulisan "CONTOH", ≤ 5 MB) |
| Foto KK | `contoh-kk.pdf` (PDF tulisan "CONTOH", ≤ 5 MB) |

## 2. Donatur Institusi

| Langkah | Isian | Nilai |
|---|---|---|
| 1 | Jenis Donatur | Institusi |
| 1 | Kategori Donatur | ✔ Infaq Terikat |
| 1 | Nama | PT Contoh Demo Abadi |
| 1 | Alamat | Jl. Contoh Demo No. 20, Makassar |
| 1 | No. HP | 081200000202 |
| 1 | Email | csr.demo@example.com |
| 2 | Negara → Provinsi → Kota → Gerai | Indonesia → Sulawesi Selatan → Makassar → Outlet Demo Panakkukang |
| 3–4 | (dikosongkan) | — |

Klik **Simpan** tanpa upload.

## 3. Edit dan Status

1. **Edit** Budi Demo → Langkah 1 → No. HP `081200000203` → **Simpan**.
2. Di tabel, klik **Nonaktifkan** pada PT Contoh Demo Abadi → status **Nonaktif**.
3. Klik **Aktifkan** → status kembali **Aktif**.
4. Klik **Blokir** → status **Diblokir**.
5. Klik **Detail** Budi Demo → **Unduh** Foto KTP → file PDF terunduh.

## 4. Pencarian dan Filter

| Aksi | Hasil yang diharapkan |
|---|---|
| Cari `081200000203` | Budi Demo muncul (HP Donatur bisa dicari) |
| Cari `Budi` | Budi Demo muncul |
| Filter Kota *Gowa* | Tabel kosong |

## 5. Uji Negatif

| Aksi | Pesan yang diharapkan |
|---|---|
| Pekerjaan *Wiraswasta*, Bidang Usaha dikosongkan | Bidang Usaha wajib diisi untuk Pekerjaan bertipe pengusaha |
| Upload sebelum klik Simpan | Simpan data Donatur terlebih dahulu sebelum mengunggah foto/dokumen |
| Foto Rumah berformat PDF | Gagal mengunggah file |
| Foto KTP berukuran > 5 MB | Gagal mengunggah file |
| Gerai *Outlet Demo Sungguminasa* (di luar scope Admin Gerai) | Gerai tidak muncul di pilihan |
| Bidang Usaha *Contoh Nonaktif* (dinonaktifkan di file 01) | Tidak muncul di pilihan |

## 6. Uji Scope

| Login sebagai | Hasil yang diharapkan |
|---|---|
| `operator.sulbar@example.com` | Budi Demo dan PT Contoh Demo Abadi **tidak** terlihat |
| `test@example.com` (All Organization) | Keduanya terlihat |

**Selesai.**
