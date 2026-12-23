# 01 — Contoh Input: Data Master

**Prasyarat:** `php artisan migrate:fresh --seed` sudah dijalankan.
**Login sebagai:** `test@example.com` / `password` (super-admin).
**Menu:** *Sidebar → Data Master* (bagian 7 ada di *Sidebar → Program*).

Data ini menjadi fondasi semua modul. Urutannya wajib diikuti, karena setiap tingkat bergantung
pada tingkat di atasnya.

## 1. Wilayah (Negara → Provinsi → Kota → Outlet)

### 1.1 Negara — *Data Master → Negara*

| Kode | Nama | Aktif |
|---|---|---|
| ID | Indonesia | ✔ |

### 1.2 Provinsi — *Data Master → Provinsi*

| Negara | Kode | Nama | Aktif |
|---|---|---|---|
| Indonesia | SULSEL | Sulawesi Selatan | ✔ |
| Indonesia | SULBAR | Sulawesi Barat | ✔ |

### 1.3 Kota — *Data Master → Kota*

| Negara → Provinsi | Kode | Nama | Aktif |
|---|---|---|---|
| Indonesia → Sulawesi Selatan | MKS | Makassar | ✔ |
| Indonesia → Sulawesi Selatan | GOWA | Gowa | ✔ |
| Indonesia → Sulawesi Barat | MMJ | Mamuju | ✔ |

### 1.4 Outlet — *Data Master → Outlet*

| Negara → Provinsi → Kota | Kode | Nama | Aktif |
|---|---|---|---|
| Indonesia → Sulawesi Selatan → Makassar | MKS-PNK | Outlet Demo Panakkukang | ✔ |
| Indonesia → Sulawesi Selatan → Makassar | MKS-TML | Outlet Demo Tamalanrea | ✔ |
| Indonesia → Sulawesi Selatan → Gowa | GOWA-SGM | Outlet Demo Sungguminasa | ✔ |
| Indonesia → Sulawesi Barat → Mamuju | MMJ-01 | Outlet Demo Mamuju | ✔ |

**Hasil yang diharapkan:** setiap data muncul di tabel. Di form Donatur/Mustahik, pilihan
Negara → Provinsi → Kota → Outlet menyaring sesuai pilihan sebelumnya.

**Uji negatif:**

| Aksi | Pesan yang diharapkan |
|---|---|
| Tambah Negara lagi dengan Kode `ID` | Kode sudah digunakan |
| Simpan Outlet tanpa memilih Kota | Form tidak tersimpan, isian Kota ditandai wajib |

## 2. Unit Organisasi — *Data Master → Unit Organisasi*

Unit Organisasi menentukan **wilayah kerja user** dan **jalur approval SPP**. Setiap unit
selain Pusat **wajib dihubungkan ke data wilayah** lewat isian di bawah Kode. Label isian itu
berubah sesuai tipe: Negara, Provinsi, Kota, atau Outlet.

Isi dari atas ke bawah:

| No | Tipe Unit | Nama | Kode | Wilayah terkait | Induk |
|---|---|---|---|---|---|
| 1 | Pusat (Global) | Pusat Demo WIZ | PUSAT | — | -- tanpa induk (root) -- |
| 2 | Negara | Nasional Demo Indonesia | NAS-ID | Negara: Indonesia | Pusat Demo WIZ |
| 3 | Provinsi | Wilayah Demo Sulsel | WIL-SULSEL | Provinsi: Sulawesi Selatan | Nasional Demo Indonesia |
| 4 | Provinsi | Wilayah Demo Sulbar | WIL-SULBAR | Provinsi: Sulawesi Barat | Nasional Demo Indonesia |
| 5 | Kota | Kota Demo Makassar | KOTA-MKS | Kota: Makassar | Wilayah Demo Sulsel |
| 6 | Kota | Kota Demo Gowa | KOTA-GOWA | Kota: Gowa | Wilayah Demo Sulsel |
| 7 | Outlet | Gerai Demo Panakkukang | GER-PNK | Outlet: Outlet Demo Panakkukang | Kota Demo Makassar |
| 8 | Outlet | Gerai Demo Tamalanrea | GER-TML | Outlet: Outlet Demo Tamalanrea | Kota Demo Makassar |
| 9 | Outlet | Gerai Demo Sungguminasa | GER-SGM | Outlet: Outlet Demo Sungguminasa | Kota Demo Gowa |
| 10 | Kota | Kota Demo Mamuju | KOTA-MMJ | Kota: Mamuju | Wilayah Demo Sulbar |
| 11 | Outlet | Gerai Demo Mamuju | GER-MMJ | Outlet: Outlet Demo Mamuju | Kota Demo Mamuju |

Struktur yang terbentuk (dipakai sebagai tahap approval SPP di file 06):

```
Pusat Demo WIZ
└── Nasional Demo Indonesia
    ├── Wilayah Demo Sulsel
    │   ├── Kota Demo Makassar
    │   │   ├── Gerai Demo Panakkukang   ← unit pengaju SPP
    │   │   └── Gerai Demo Tamalanrea
    │   └── Kota Demo Gowa
    │       └── Gerai Demo Sungguminasa
    └── Wilayah Demo Sulbar             ← dipakai uji scope (tidak boleh terlihat user Sulsel)
        └── Kota Demo Mamuju
            └── Gerai Demo Mamuju
```

> **Penting:** Donatur dan Mustahik hanya terlihat oleh user yang scope-nya mencakup unit
> **Outlet yang terhubung ke Outlet wilayah** data tersebut. Jika isian wilayah pada unit
> dikosongkan, user di unit itu tidak akan melihat data apa pun.

**Opsional:** setelah tersimpan, klik **Edit** pada *Pusat Demo WIZ*, lalu **Ganti Logo**
(gambar PNG ≤ 2 MB).

**Uji negatif:**

| Aksi | Pesan yang diharapkan |
|---|---|
| Tipe **Kota**, Induk dikosongkan | Unit bertipe city harus memiliki parent. |
| Tipe **Outlet**, Induk *Wilayah Demo Sulsel* | Unit bertipe outlet harus memiliki parent bertipe salah satu dari: ... |
| Nama *Kota Demo Makassar* dipakai lagi | Nama unit organisasi "Kota Demo Makassar" sudah digunakan. |

## 3. Jabatan — *Data Master → Jabatan*

| Kode | Nama | Eligibility Level Unit | Aktif |
|---|---|---|---|
| KEPALA-GERAI | Kepala Gerai Demo | Outlet | ✔ |
| STAF-GERAI | Staf Gerai Demo | Outlet, Kota | ✔ |
| KEPALA-WILAYAH | Kepala Wilayah Demo | Provinsi | ✔ |

**Uji negatif (di file 03):** amanah *Kepala Wilayah Demo* di unit *Gerai Demo Panakkukang* →
*Position ini tidak eligible untuk level organisasi tujuan (BR-POS-04).*

## 4. Data Acuan Kepegawaian

Sudah diisi seeder. Cukup periksa datanya ada:

- *Data Master → Jenis Hubungan Kerja*: Tetap, Kontrak, Magang/Honorer.
- *Data Master → Tingkat Pendidikan*: SD sampai S3.
- *Data Master → Jenis Dokumen*: KTP, Kartu Keluarga, Ijazah, Sertifikat Pelatihan, Kontrak Kerja, Foto.

## 5. Data Acuan Donatur dan Mustahik

### 5.1 Jenis Donatur — *Data Master → Jenis Donatur*

| Nama | Aktif |
|---|---|
| Individu | ✔ |
| Institusi | ✔ |
| Masjid | ✔ |
| Toko/Warung | ✔ |

Keempat jenis di atas sudah dibuat oleh seeder.

### 5.1b Kategori Donatur — *Data Master → Donatur → Kategori Donatur*

Tiga kategori awal sudah dibuat oleh seeder. Cukup periksa isinya:

| Nama | Aktif |
|---|---|
| Zakat | ✔ |
| Infaq Tidak Terikat | ✔ |
| Infaq Terikat | ✔ |

Coba klik **Edit** pada **Zakat**: checkbox Aktif terkunci dan tidak ada tombol **Nonaktifkan**, karena ketiga kategori ini dipakai sebagai Jenis Dana.

### 5.2 Pekerjaan — *Data Master → Pekerjaan*

| Nama | Pengusaha? | Aktif |
|---|---|---|
| Karyawan Swasta | ✘ | ✔ |
| Wiraswasta | ✔ | ✔ |
| Buruh Harian | ✘ | ✔ |
| Tidak Bekerja | ✘ | ✔ |

### 5.3 Bidang Usaha — *Data Master → Bidang Usaha*

| Nama | Aktif |
|---|---|
| Perdagangan | ✔ |
| Kuliner | ✔ |
| Pertanian | ✔ |

### 5.4 Metode Pembayaran — *Data Master → Penghimpunan → Metode Pembayaran*

14 metode awal sudah dibuat oleh seeder: Tunai; QRIS, DANA, OVO, GoPay, LinkAja; BSI, Bank Muamalat, BCA Syariah, CIMB Niaga Syariah, Maybank, BNI, Mandiri, BRI. Tambahkan satu:

| Grup | Nama | Aktif |
|---|---|---|
| Transfer Bank | Bank Sulselbar Syariah | ✔ |

**Hasil yang diharapkan:**
- Grup **Tunai** tidak bisa dipilih di form tambah.
- Saat **Edit**, grup terkunci.
- Baris **Tunai** tidak punya tombol **Nonaktifkan**.
- Menambah **BSI** lagi di grup Transfer Bank ditolak karena nama sudah ada di grup itu.

### 5.5 Rekening Penerimaan — *Data Master → Penghimpunan → Rekening Penerimaan*

| Metode | No. Rekening / ID Merchant | Atas Nama | Unit Pemilik | Aktif |
|---|---|---|---|---|
| BSI | 7123456789 | LAZNAS Wahdah Inspirasi Zakat | (unit Pusat/Provinsi) | ✔ |
| QRIS | ID1020304050 | WIZ Sulsel | (unit Provinsi) | ✔ |

**Hasil yang diharapkan:**
- Pilihan metode tidak memuat **Tunai**.
- Saat **Edit**, metode dan unit pemilik terkunci.
- Menyimpan no rekening **7123456789** lagi untuk BSI ditolak.

## 6. Uji Aktif/Nonaktif

1. Tambah Bidang Usaha **Contoh Nonaktif**, lalu klik **Nonaktifkan**.
2. **Hasil:** bidang usaha ini tidak muncul di pilihan form Donatur (file 04).

## 7. Data Acuan Program — *Sidebar → Program*

| Menu | Nama (Aktif ✔) |
|---|---|
| Klaster Program | Ekonomi, Pendidikan, Kesehatan |
| Bidang Program | Pemberdayaan, Bantuan Langsung |
| Sumber Dana | Dana Zakat, Dana Infak |
| Jenis Penyaluran | Tunai, Barang |
| Kategori Asnaf | (sudah dari seeder, 8 asnaf) |

**Selesai.** Lanjut ke [02-access.md](02-access.md).
