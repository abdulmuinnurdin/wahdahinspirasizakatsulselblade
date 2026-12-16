# Data Mustahik

Menu **Mustahik** menyimpan data calon/penerima manfaat zakat: alamat, identitas, kondisi
keluarga, serta kondisi pekerjaan dan ekonomi. Data ini menjadi dasar penilaian kelayakan
penerima bantuan.

> **Siapa yang bisa memakai:** pengguna dengan izin akses `mustahik.view` (melihat),
> `mustahik.create` (menambah), `mustahik.update` (mengubah), dan `mustahik.manage`
> (mengubah status). Anda hanya melihat mustahik di **wilayah kerja** Anda.

**Cara membuka:** *Sidebar → Data → Mustahik*

## 1. Melihat dan Mencari Mustahik

1. Pilih filter **Negara → Provinsi → Kota → Gerai** (berjenjang) jika perlu.
2. Ketik kata kunci di kotak pencarian.
3. Klik **Cari**. Klik **Atur Ulang Filter** untuk menghapus filter.

Kolom tabel: **Kode Mustahik**, **Nama**, **Kota**, **Gerai**, dan **Status**.

## 2. Menambah Mustahik

Klik **Tambah Mustahik** di pojok atas. Form terdiri dari enam langkah. Kolom bertanda **\*** wajib
diisi. Gunakan **Lanjut** dan **Sebelumnya** untuk berpindah langkah.

### Langkah 1: Data Utama

| Isian | Wajib? | Penjelasan |
|---|---|---|
| Nama | Ya | Nama lengkap mustahik |
| No. HP | Ya | Nomor HP yang bisa dihubungi |
| Status Domisili | Ya | **Tetap**, **Sementara**, atau **Mengungsi** |

### Langkah 2: Alamat & Lokasi

| Isian | Wajib? | Penjelasan |
|---|---|---|
| Alamat KTP | Ya | Alamat sesuai KTP |
| Alamat Domisili | Ya | Alamat tempat tinggal saat ini |
| Negara → Provinsi → Kota → Gerai | Ya | Pilih berurutan. Gerai hanya yang ada di wilayah kerja Anda |
| Kecamatan, Kelurahan/Desa | Ya | Diketik manual |
| Dusun/Lingkungan, RT, RW, Kode Pos | Tidak | Isi jika tersedia |
| Lintang, Bujur | Tidak | Titik koordinat rumah/lokasi mustahik |

### Langkah 3: Identitas (opsional)

Jenis Kelamin, Agama, Tempat Lahir, Tanggal Lahir, **NIK**, **No. KK**, **Status Perkawinan**
(Belum Menikah, Menikah, Cerai Hidup, Cerai Mati), dan **Status Kependudukan** (WNI/WNA).

### Langkah 4: Keluarga (opsional)

| Isian | Penjelasan |
|---|---|
| Nama Kepala Keluarga | Nama kepala keluarga |
| Hubungan dengan Kepala Keluarga | Diri Sendiri, Suami, Istri, Anak, Orang Tua, Lainnya |
| Jumlah Anggota Keluarga, Jumlah Tanggungan | Jumlah orang dalam keluarga dan yang ditanggung |
| Jumlah Anak, Anak Sekolah, Anak Putus Sekolah | Kondisi pendidikan anak |
| Jumlah Lansia, Penyandang Disabilitas, Anggota Tidak Bekerja | Kondisi anggota keluarga |
| Status Yatim/Piatu | Yatim, Piatu, Yatim Piatu, atau Tidak |

### Langkah 5: Pekerjaan & Ekonomi (opsional)

| Kelompok | Isian |
|---|---|
| Pekerjaan | Pekerjaan (ketik untuk mencari, atau pilih **Tambah "..." sebagai pekerjaan baru**), Bidang Usaha (**wajib** jika pekerjaan tergolong pengusaha), Pekerjaan Sampingan, Status Pekerjaan (Tetap, Kontrak, Harian, Tidak Bekerja), Nama Tempat Kerja |
| Penghasilan | Penghasilan Utama, Penghasilan Tambahan, Penghasilan Pasangan, Penghasilan Anggota Keluarga Lain. **Total Penghasilan Keluarga** dihitung otomatis |
| Pengeluaran | Makanan, Pendidikan, Kesehatan, Tempat Tinggal, Transportasi |
| Utang & Aset | Jumlah Utang/Cicilan, Sumber Utang, Aset Produktif, Aset Nonproduktif |

> Semakin lengkap langkah 4 dan 5, semakin mudah tim menilai kelayakan mustahik.

### Langkah 6: Data Unggahan, lalu Simpan

1. Klik **Simpan**. Muncul pesan bahwa data Mustahik berhasil disimpan. **Kode Mustahik** dibuat otomatis dan status awal langsung **Aktif**.
2. Setelah tersimpan, tombol **Unggah** bisa dipakai untuk **Foto Profil**, **Foto Rumah/Lokasi**, **Foto KTP**, dan **Foto KK**.
3. Pilih file **PDF, JPG, atau PNG**, maksimal **5 MB**. Muncul pesan *"Berkas berhasil diunggah."*
4. Klik **Detail** untuk melihat hasilnya, atau **Kembali ke Daftar**.

> Seluruh foto mustahik bersifat rahasia dan hanya bisa dibuka lewat tombol **Unduh** atau
> **Lihat Berkas** oleh pengguna yang berhak.

## 3. Melihat Detail Mustahik

Klik **Detail** pada baris mustahik untuk melihat seluruh data dalam satu halaman, termasuk
foto yang sudah diunggah (klik ikon file untuk melihat, **Unduh** untuk menyimpan). Jika
koordinat terisi, klik **Buka di Peta** untuk melihat lokasi.

## 4. Mengubah Mustahik

1. Klik **Ubah** pada baris mustahik (atau tombol **Ubah** di halaman Detail).
2. Semua data tampil dalam satu halaman. Ubah isian yang diperlukan. Foto bisa diganti dengan mengunggah ulang.
3. Klik **Perbarui**. Klik **Batal Ubah** jika tidak jadi mengubah.

Anda tidak bisa membuka, mengubah, atau memindahkan mustahik ke gerai di luar wilayah kerja Anda.

## 5. Mengubah Status Mustahik

- Klik **Nonaktifkan** jika mustahik tidak lagi menjadi penerima manfaat.
- Klik **Aktifkan** untuk mengaktifkannya kembali.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Simpan data Mustahik terlebih dahulu sebelum mengunggah foto/dokumen | Tombol unggah dipakai sebelum data disimpan | Klik **Simpan** di langkah terakhir dulu |
| Gagal mengunggah file | Format atau ukuran file tidak sesuai | Gunakan PDF/JPG/PNG maksimal 5 MB |
| ... wajib diisi | Ada kolom wajib (**\***) yang kosong | Form otomatis pindah ke langkah yang bermasalah; lengkapi kolom yang ditandai |
| Gerai tidak bisa dipilih | Gerai berada di luar wilayah kerja Anda | Hubungi administrator |
