# 05 — Contoh Input: Data Mustahik

**Prasyarat:** [01-data-master.md](01-data-master.md) dan [02-access.md](02-access.md) selesai.
**Login sebagai:** `admin.gerai@example.com` / `Demo12345!` (Admin Gerai, scope Gerai Demo Panakkukang).
**Menu:** *Sidebar → Data → Mustahik*

Alur yang diuji: tambah mustahik (wizard enam langkah) → upload foto → detail → edit → ubah status → cek scope.

## 1. Mustahik Lengkap — klik **Add Mustahik**

### Langkah 1–2: Data Utama + Alamat & Lokasi

| Isian | Nilai |
|---|---|
| Nama | Fatimah Demo |
| No. HP | 081200000301 |
| Status Domisili | Tetap |
| Alamat KTP | Jl. Contoh Demo No. 30, Panakkukang, Makassar |
| Alamat Domisili | Jl. Contoh Demo No. 30, Panakkukang, Makassar |
| Negara → Provinsi → Kota → Gerai | Indonesia → Sulawesi Selatan → Makassar → Outlet Demo Panakkukang |
| Kecamatan | Panakkukang |
| Kelurahan/Desa | Kelurahan Demo |
| Dusun/Lingkungan | Lingkungan Demo |
| RT / RW | 001 / 002 |
| Kode Pos | 90231 |
| Latitude / Longitude | -5.1500 / 119.4400 |

### Langkah 3: Identitas

| Isian | Nilai |
|---|---|
| Jenis Kelamin | Perempuan |
| Tempat Lahir | Makassar |
| Tanggal Lahir | 1975-07-01 |
| Agama | Islam |
| NIK | 7371000000000301 |
| No. KK | 7371000000000302 |
| Status Perkawinan | Cerai Mati |
| Status Kependudukan | WNI |

### Langkah 4: Keluarga

| Isian | Nilai |
|---|---|
| Nama Kepala Keluarga | Fatimah Demo |
| Hubungan dengan Kepala Keluarga | Diri Sendiri |
| Jumlah Anggota Keluarga | 4 |
| Jumlah Tanggungan | 3 |
| Jumlah Anak | 3 |
| Anak Sekolah | 2 |
| Anak Putus Sekolah | 1 |
| Jumlah Lansia | 0 |
| Penyandang Disabilitas | 0 |
| Anggota Tidak Bekerja | 3 |
| Status Yatim/Piatu | Tidak |

### Langkah 5: Pekerjaan & Ekonomi

| Isian | Nilai |
|---|---|
| Pekerjaan | Buruh Harian |
| Pekerjaan Sampingan | Menjual kue |
| Status Pekerjaan | Harian |
| Nama Tempat Kerja | Pasar Demo |
| Bidang Usaha | Kuliner |
| Penghasilan Utama | 1200000 |
| Penghasilan Tambahan | 300000 |
| Penghasilan Pasangan | 0 |
| Penghasilan Anggota Keluarga Lain | 0 |
| Pengeluaran Makanan | 900000 |
| Pengeluaran Pendidikan | 250000 |
| Pengeluaran Kesehatan | 100000 |
| Pengeluaran Tempat Tinggal | 300000 |
| Pengeluaran Transportasi | 150000 |
| Jumlah Utang/Cicilan | 2000000 |
| Sumber Utang | Koperasi Demo |
| Aset Produktif | Gerobak kue |
| Aset Nonproduktif | Televisi |

Klik **Lanjut** ke langkah 6 (Data Upload) → **Simpan**.

**Hasil:** **Kode Mustahik** terisi otomatis, status **Aktif**.

### Upload foto (setelah disimpan)

| Foto | File contoh (PDF/JPG/PNG, ≤ 5 MB) |
|---|---|
| Foto Rumah/Lokasi | `contoh-rumah.jpg` |
| Foto Profil | `contoh-foto.jpg` |
| Foto KTP | `contoh-ktp.pdf` |
| Foto KK | `contoh-kk.pdf` |

**Hasil:** pesan *"File berhasil diunggah."* untuk setiap foto. Tombol **Unduh** mengunduh file.

## 2. Mustahik Minimal (hanya Data Wajib)

| Isian | Nilai |
|---|---|
| Nama | Rahmat Demo |
| No. HP | 081200000303 |
| Status Domisili | Mengungsi |
| Alamat KTP | Jl. Contoh Demo No. 31, Makassar |
| Alamat Domisili | Posko Pengungsian Demo, Makassar |
| Negara → Provinsi → Kota → Gerai | Indonesia → Sulawesi Selatan → Makassar → Outlet Demo Panakkukang |
| Kecamatan | Tamalanrea |
| Kelurahan/Desa | Kelurahan Demo Dua |

Klik **Lanjut** sampai langkah 6 → **Simpan** → berhasil walau langkah 3–5 kosong.

## 3. Edit dan Status

1. **Detail** Rahmat Demo → semua data tampil dalam satu halaman, URL tidak memuat ID angka.
2. **Edit** Rahmat Demo → Status Domisili **Sementara** → **Update**.
3. **Nonaktifkan** Rahmat Demo → status **Nonaktif**. **Aktifkan** → **Aktif** lagi.

## 4. Uji Negatif

| Aksi | Pesan yang diharapkan |
|---|---|
| Simpan dengan Kecamatan kosong | Form tidak tersimpan, Kecamatan ditandai wajib |
| Unggah sebelum Simpan | Simpan data Mustahik terlebih dahulu sebelum mengunggah foto/dokumen |
| Foto KTP berformat `.docx` | Gagal mengunggah file |
| Jumlah Anak `-1` | Ditolak: nilai minimal 0 |

## 5. Uji Scope dan Data Sensitif

| Aksi | Hasil yang diharapkan |
|---|---|
| Login `operator.sulbar@example.com`, buka Mustahik | Fatimah Demo dan Rahmat Demo **tidak** terlihat |
| Buka URL Detail Fatimah Demo (disalin dari akun Admin Gerai) | Halaman **403** — di luar wilayah kerja |
| Ganti token di URL Detail dengan angka ID | Halaman **404** |
| Cari `081200000301` di tabel | **Tidak** ditemukan. HP Mustahik dienkripsi dan tidak ikut pencarian teks |
| Cek tabel `mustahiks` di database (developer) | Kolom `nik`, `no_kk`, `phone` berisi ciphertext, bukan angka asli |

**Selesai.**
