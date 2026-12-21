# Data Donatur

Menu **Donatur** menyimpan data pemberi donasi, baik **Individu** maupun **Institusi**,
lengkap dengan lokasi gerai, identitas, pekerjaan, dan foto dokumen.

> **Siapa yang bisa memakai:** pengguna dengan izin akses `donatur.view` (melihat),
> `donatur.create` (menambah), `donatur.update` (mengubah), dan `donatur.manage` (mengubah
> status). Anda hanya melihat donatur di **wilayah kerja** Anda.

**Cara membuka:** *Sidebar → Data → Donatur*

## 1. Melihat dan Mencari Donatur

1. Pilih filter **Negara → Provinsi → Kota → Gerai** (berjenjang) dan/atau **Kategori** jika perlu.
2. Ketik kata kunci di kotak pencarian.
3. Klik **Cari**. Klik **Atur Ulang Filter** untuk menghapus filter.

Kolom tabel: **Kode Donatur**, **Nama**, **Jenis Donatur**, **Kategori Donatur**, **Kota**,
**Gerai**, dan **Status**.

## 2. Menambah Donatur

Klik **Tambah Donatur** di pojok atas. Form terdiri dari lima langkah. Kolom bertanda **\*** wajib
diisi. Gunakan **Lanjut** dan **Sebelumnya** untuk berpindah langkah.

### Langkah 1: Data Utama

| Isian | Wajib? | Penjelasan |
|---|---|---|
| Jenis Donatur | Ya | Individu atau Institusi |
| Kategori Donatur | Ya | Centang minimal satu: Zakat, Infaq Tidak Terikat, Infaq Terikat. Boleh lebih dari satu |
| Nama | Ya | Nama donatur atau nama institusi |
| Alamat | Ya | Alamat lengkap |
| No. HP | Ya | Nomor HP yang bisa dihubungi |
| Email | Tidak | Alamat email |

### Langkah 2: Data Lokasi

Pilih berurutan **Negara → Provinsi → Kota → Gerai** (semua wajib). Gerai yang bisa dipilih
hanya yang berada di wilayah kerja Anda.

### Langkah 3: Data Identitas (opsional)

| Isian | Penjelasan |
|---|---|
| Lintang, Bujur | Titik koordinat rumah/lokasi donatur |
| Jenis Kelamin | Laki-laki atau Perempuan |
| Tanggal Lahir, Tempat Lahir | Untuk identifikasi dan segmentasi |
| NIK | Nomor Induk Kependudukan, jika diperlukan untuk verifikasi |
| NPWP | Jika diperlukan untuk administrasi pajak |
| NPWZ | Nomor Pokok Wajib Zakat (disarankan diisi) |
| Sumber Informasi WIZ | Dari mana donatur mengenal lembaga |

### Langkah 4: Data Pekerjaan (opsional)

| Isian | Penjelasan |
|---|---|
| Pekerjaan | Ketik untuk mencari. Jika belum ada di daftar, pilih **Tambah "..." sebagai pekerjaan baru** |
| Nama Perusahaan | Tempat bekerja |
| Jabatan | Jabatan di tempat kerja |
| Bidang Usaha | **Wajib** jika pekerjaan tergolong pengusaha |
| Penghasilan | Hanya untuk layanan yang relevan |
| Pendidikan | Pendidikan terakhir |

### Langkah 5: Data Unggahan, lalu Simpan

1. Klik **Simpan**. Muncul pesan bahwa data Donatur berhasil disimpan. **Kode Donatur** dibuat otomatis dan status awal langsung **Aktif**.
2. Setelah tersimpan, tombol **Unggah** di bagian **Data Unggahan** bisa dipakai:
   - **Foto Rumah/Lokasi**
   - **Foto KTP**
   - **Foto KK**
3. Klik **Unggah** pada masing-masing, lalu pilih file:

   | Foto | Format | Ukuran maks. |
   |---|---|---|
   | Foto Rumah/Lokasi | JPG, PNG, WEBP | 2 MB |
   | Foto KTP, Foto KK | PDF, JPG, PNG | 5 MB |

4. Klik **Kembali ke Daftar** setelah selesai.

> Foto dan dokumen **hanya bisa diunggah setelah data disimpan**. Foto KTP dan KK bersifat
> rahasia dan hanya bisa dibuka lewat tombol **Unduh** oleh pengguna yang berhak.

## 3. Melihat Detail Donatur

Klik **Detail** pada baris donatur untuk melihat seluruh data beserta foto yang sudah
diunggah (**Lihat Berkas** / **Unduh**).

Kategori Donatur tampil sebagai label di bagian **Data Utama**:

- Label bertanda **⚡ otomatis** berarti kategori itu ditambahkan aplikasi karena donatur
  bertransaksi di Program dengan kategori tersebut.
- Label abu-abu bertanda **(nonaktif)** berarti kategori itu sudah dinonaktifkan di Data Master,
  tetapi tetap tercatat pada donatur ini.

## 4. Mengubah Donatur

1. Klik **Ubah** pada baris donatur.
2. Ubah data di langkah yang diperlukan. Foto bisa diganti dengan mengunggah ulang.
3. Klik **Simpan**.

Anda tidak bisa memindahkan donatur ke gerai di luar wilayah kerja Anda.

**Kategori Donatur saat mengubah:**

- Minimal satu kategori harus tetap tercentang.
- Kategori yang ditambahkan otomatis dari transaksi boleh dilepas (hapus centang).
- Kategori nonaktif yang sudah dimiliki donatur tetap tampil dan boleh dipertahankan, tetapi
  kategori nonaktif tidak bisa ditambahkan baru.
- Donatur lama yang belum punya kategori wajib dipilihkan kategori saat diubah.

**Kategori otomatis dari transaksi:** setiap Program punya satu Kategori Donatur. Saat donatur
bertransaksi di kampanye Program tersebut dan belum punya kategorinya, kategori itu ditambahkan
otomatis. Kategori lain tidak berubah. Jika kategori Program tersebut sudah dinonaktifkan, tidak
ada kategori yang ditambahkan. Fitur ini berjalan setelah modul Transaksi Donasi
tersedia.

## 5. Mengubah Status Donatur

| Status | Arti | Tombol |
|---|---|---|
| **Aktif** | Donatur aktif (status awal saat dibuat) | **Aktifkan** |
| **Nonaktif** | Donatur tidak aktif lagi | **Nonaktifkan** |
| **Diblokir** | Donatur diblokir, misalnya karena data bermasalah | **Blokir** |

Klik tombol status yang sesuai pada baris donatur di tabel.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Simpan data Donatur terlebih dahulu sebelum mengunggah foto/dokumen | Mencoba unggah sebelum disimpan | Klik **Simpan** dulu |
| Gagal mengunggah file | Format atau ukuran file tidak sesuai | Foto Rumah: JPG/PNG/WEBP maks. 2 MB. Foto KTP/KK: PDF/JPG/PNG maks. 5 MB |
| Bidang Usaha wajib diisi untuk Pekerjaan bertipe pengusaha | Pekerjaan yang dipilih tergolong pengusaha | Pilih **Bidang Usaha** |
| Gerai tidak bisa dipilih | Gerai berada di luar wilayah kerja Anda | Hubungi administrator jika wilayah kerja Anda perlu ditambah |
| Pilih minimal satu Kategori Donatur | Belum ada kategori yang dicentang | Centang minimal satu **Kategori Donatur** |
| Kategori Donatur tidak ditemukan atau sudah nonaktif | Kategori yang dipilih sudah dinonaktifkan | Pilih kategori lain yang aktif |
