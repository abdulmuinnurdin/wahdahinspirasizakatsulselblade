# Program

Menu **Program** dipakai untuk merencanakan kegiatan dan mengajukan pencairan dana. Hubungan
datanya bertingkat:

**Target Tahunan → Program → Kampanye (Kegiatan) → SPP (permintaan pencairan dana)**

> **Siapa yang bisa memakai:** pengguna dengan izin akses program, misalnya `annual-goal.*`,
> `program.*`, `program-campaign.*`, dan `program-disbursement.*` (`.create` untuk
> mengajukan, `.approve` untuk menyetujui, `.disburse` untuk menandai pencairan).

Urutan kerja yang disarankan:

1. Lengkapi data acuan program (bagian 6).
2. Buat **Target Tahunan**.
3. Buat **Program** di bawah Target Tahunan.
4. Buat **Kampanye** di bawah Program.
5. Ajukan **SPP** untuk Kampanye, lalu ikuti proses persetujuan.

## 1. Target Tahunan

**Cara membuka:** *Sidebar → Program → Target Tahunan*

Target Tahunan adalah target lembaga dalam satu tahun dan menjadi induk semua Program.

1. Di bagian atas, pilih **Tahun** untuk menampilkan Target Tahunan pada tahun tersebut.
2. Di form **Tambah Target Tahunan**, isi:

   | Isian | Wajib? | Penjelasan |
   |---|---|---|
   | Tahun | Ya | Tahun target, misalnya 2027 |
   | Nama | Ya | Nama target |
   | Target Dana | Tidak | Nominal target dalam rupiah |
   | Deskripsi | Tidak | Penjelasan singkat |
   | Status | Ya | **Draf** (masih disusun), **Aktif** (berjalan), **Ditutup** (selesai) |

3. Klik **Simpan**.

Untuk mengubah, klik **Ubah** di tabel, ubah isinya, lalu **Perbarui**.

## 2. Daftar Program

**Cara membuka:** *Sidebar → Program → Daftar Program*

1. Di form **Tambah Program**, isi:

   | Isian | Wajib? | Penjelasan |
   |---|---|---|
   | Target Tahunan | Ya | Target tahunan induk program ini |
   | Klaster Program | Ya | Kelompok besar program |
   | Bidang Program | Ya | Bidang program |
   | Kategori Donatur | Ya | Satu kategori. Donatur yang bertransaksi di program ini otomatis mendapat kategori ini |
   | Unit Organisasi | Ya | Unit pelaksana program |
   | Nama | Ya | Nama program |
   | Target Dana | Tidak | Nominal target |
   | Deskripsi | Tidak | Penjelasan singkat |
   | Status | Ya | Draf, Aktif, atau Ditutup |

2. Klik **Simpan**. **Kode** program dibuat otomatis oleh aplikasi.

Gunakan kotak pencarian untuk mencari berdasarkan nama atau kode.

## 3. Kampanye

**Cara membuka:** *Sidebar → Program → Kampanye*

Kampanye adalah kegiatan nyata di bawah sebuah Program, misalnya "Tebar Sembako Ramadhan".

1. Di form **Tambah Kampanye**, pilih **Program**, lalu isi **Nama**.
2. Isi **Tanggal Mulai**, **Tanggal Selesai**, **Target Dana**, dan **Deskripsi** jika ada.
3. Pilih **Status**: **Direncanakan**, **Berjalan**, **Selesai**, atau **Dibatalkan**.
4. Klik **Simpan**.

Di atas tabel, pilih **Filter Program** untuk menampilkan kampanye dari satu program saja, atau
ketik nama kampanye di kotak pencarian.

## 4. SPP & Persetujuan

**Cara membuka:** *Sidebar → Program → SPP & Persetujuan*

**SPP (Surat Permintaan Pencairan)** adalah pengajuan dana untuk sebuah kegiatan. SPP disetujui
secara **berjenjang**, dari unit pengaju naik ke unit di atasnya sampai unit paling atas.

### Mengajukan SPP

> Anda harus terdaftar di sebuah unit organisasi (lewat cakupan akses) untuk bisa mengajukan SPP.
> Jika belum, muncul pesan *"Anda belum terdaftar di unit organisasi mana pun..."*.

1. Di form **Tambah SPP**, isi:

   | Isian | Wajib? | Penjelasan |
   |---|---|---|
   | Kegiatan | Ya | Kampanye yang dibiayai |
   | Unit Pengaju | Ya | Terisi otomatis dari unit Anda. Jika Anda terdaftar di lebih dari satu unit, pilih salah satu |
   | Tanggal Kegiatan | Ya | Tanggal pelaksanaan |
   | Kategori Asnaf | Ya | Golongan penerima |
   | Jumlah Mustahik | Ya | Jumlah mustahik penerima |
   | Jumlah Penerima Manfaat | Ya | Jumlah orang yang menerima manfaat |
   | Total Permintaan Dana | Ya | Nominal yang diminta |
   | Sumber Dana | Ya | Asal dana yang dipakai |
   | Jenis Penyaluran | Ya | Bentuk penyaluran |
   | Catatan | Tidak | Keterangan tambahan |

2. Klik **Simpan**. Kode SPP dibuat otomatis dan status menjadi **Diajukan**.

SPP **hanya bisa diubah selama masih berstatus Diajukan**, yaitu sebelum ada pemberi persetujuan yang
memberi keputusan.

### Melihat SPP

Tabel SPP punya beberapa tab:

| Tab | Isi |
|---|---|
| **Menunggu Saya** | SPP yang menunggu keputusan Anda sebagai pemberi persetujuan |
| **Diajukan** | SPP yang sedang dalam proses persetujuan |
| **Disetujui** | SPP yang sudah disetujui semua tahap, menunggu dicairkan |
| **Ditolak** | SPP yang ditolak |
| **Dicairkan** | SPP yang dananya sudah dicairkan |
| **Semua** | Seluruh SPP |

Klik **Detail** untuk melihat isi SPP dan **Riwayat Persetujuan** (tahap, unit, pemberi persetujuan,
keputusan, catatan, dan waktu).

### Cara kerja persetujuan berjenjang

- Tahap 1 adalah unit pengaju, tahap berikutnya unit induknya, dan seterusnya sampai unit paling atas.
- Pemberi persetujuan di setiap tahap adalah pengguna yang memiliki izin akses `program-disbursement.approve` yang terdaftar **tepat di unit tahap itu**.
- **Semua** pemberi persetujuan di satu tahap harus menyetujui sebelum SPP naik ke tahap berikutnya.
- **Satu penolakan saja langsung membuat SPP ditolak** (final).
- Pengaju tidak ikut menyetujui SPP-nya sendiri.
- Tahap yang tidak punya pemberi persetujuan dilewati otomatis.

### Menyetujui atau menolak SPP (pemberi persetujuan)

1. Buka tab **Menunggu Saya**.
2. Klik **Detail** untuk memeriksa isi SPP.
3. Klik **Setujui** atau **Tolak**.
4. Isi **Catatan Keputusan**. Catatan **wajib** diisi jika menolak.
5. Konfirmasi. Muncul pesan *"SPP berhasil disetujui."* atau *"SPP berhasil ditolak."*

### Menandai SPP sudah dicairkan

Dilakukan pengguna yang memiliki izin akses `program-disbursement.disburse` (misalnya bagian keuangan)
setelah dana benar-benar diserahkan.

1. Buka tab **Disetujui**.
2. Klik **Tandai Dicairkan** pada SPP yang dimaksud.
3. Isi **Tanggal Pencairan**, lalu klik **Tandai Dicairkan**.
4. Status berubah menjadi **Dicairkan**.

## 5. Status SPP

| Status | Arti |
|---|---|
| **Diajukan** | Baru diajukan, belum ada keputusan. Masih bisa diedit |
| **Dalam Peninjauan** | Sudah ada pemberi persetujuan yang memutuskan, proses masih berjalan |
| **Disetujui** | Semua tahap menyetujui |
| **Ditolak** | Ada pemberi persetujuan yang menolak |
| **Dicairkan** | Dana sudah dicairkan |

## 6. Data Acuan Program

Submenu berikut memakai pola form + tabel biasa (isian **Nama** dan **Aktif**), sama seperti
Data Master:

| Submenu | Isi | Dipakai di |
|---|---|---|
| **Klaster Program** | Kelompok besar program | Form Program |
| **Bidang Program** | Bidang program | Form Program |
| **Kategori Asnaf** | 8 golongan penerima zakat | Form SPP |
| **Sumber Dana** | Asal dana penyaluran | Form SPP |
| **Jenis Penyaluran** | Bentuk penyaluran | Form SPP |

## 7. Dasbor Program

**Cara membuka:** *Sidebar → Program → Dasbor Program*

Halaman ini merangkum penggunaan dana per Program dan Kampanye. Isinya hanya untuk dibaca.

> **Siapa yang bisa memakai:** pengguna yang memiliki izin akses `program.view` **dan**
> `program-disbursement.view`. Angka hanya mencakup Program dalam cakupan akses Anda.

1. Pilih **Tahun**, **Klaster Program**, **Bidang Program**, atau **Unit Organisasi**. Angka
   langsung diperbarui. Memilih sebuah unit berarti termasuk semua unit di bawahnya.
2. Lihat ringkasan di bagian atas:

   | Angka | Arti |
   |---|---|
   | **Total Donasi Diterima** | Donasi yang masuk untuk kampanye di bawah Program |
   | **Total Dana Diajukan** | Jumlah semua SPP, termasuk yang ditolak |
   | **Total Dana Disetujui** | Jumlah SPP berstatus Disetujui dan Dicairkan |
   | **Total Dana Tersalurkan** | Jumlah SPP berstatus Dicairkan |
   | **% Penyaluran** | Dana tersalurkan dibanding donasi diterima |
   | **% Capaian Target Tahunan** | Dana tersalurkan dibanding target dana Target Tahunan pada tahun yang dipilih |

3. Di tabel **Rincian per Program**, klik tanda **+** di depan nama Program untuk melihat rincian
   per kampanye.

> Modul Transaksi Donasi belum tersedia. Selama itu **Total Donasi Diterima** bernilai 0 dan
> **% Penyaluran** tampil sebagai tanda "–".

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Anda belum terdaftar di unit organisasi mana pun | Belum punya cakupan akses di unit organisasi | Minta administrator menambahkan cakupan di **Hak Akses Pengguna** |
| Alasan penolakan wajib diisi | Menolak SPP tanpa catatan | Isi **Catatan Keputusan** |
| Tombol Setujui/Tolak tidak muncul | Bukan giliran tahap Anda, atau Anda tidak terdaftar di unit tahap tersebut | Cek **Riwayat Persetujuan** untuk melihat tahap yang sedang aktif |
| Aksi gagal diproses | SPP sudah diputuskan pengguna lain atau statusnya berubah | Muat ulang halaman, lalu periksa status terbaru |
