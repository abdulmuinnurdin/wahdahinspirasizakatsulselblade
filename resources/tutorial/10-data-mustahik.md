# Data Mustahik

Menu **Mustahik** menyimpan data calon/penerima manfaat zakat: alamat, identitas, kondisi
keluarga, serta kondisi pekerjaan dan ekonomi. Data ini menjadi dasar penilaian kelayakan
penerima bantuan.

> **Siapa yang bisa memakai:** pengguna dengan permission `mustahik.view` (melihat),
> `mustahik.create` (menambah), `mustahik.update` (mengubah), dan `mustahik.manage`
> (mengubah status). Anda hanya melihat mustahik di **wilayah kerja** Anda.

**Cara membuka:** *Sidebar → Data → Mustahik*

## 1. Melihat dan Mencari Mustahik

1. Pilih filter **Negara → Provinsi → Kota → Gerai** (berjenjang) jika perlu.
2. Ketik kata kunci di kotak pencarian.
3. Klik **Cari**. Klik **Reset Filter** untuk menghapus filter.

Kolom tabel: **Kode Mustahik**, **Nama**, **Kota**, **Gerai**, dan **Status**.

## 2. Menambah Mustahik

1. Klik **Add Mustahik**. Form **Add Mustahik** tampil di halaman yang sama.
2. Isi form yang terbagi menjadi empat bagian (dijelaskan di bawah).
3. Klik **Simpan**. **Kode Mustahik** dibuat otomatis dan status awal **Aktif**.
4. Setelah tersimpan, unggah foto di bagian **Tambahan Identitas** (lihat bagian 3).

### Bagian A: Data Wajib

| Isian | Penjelasan |
|---|---|
| Nama | Nama lengkap mustahik |
| No. HP | Nomor HP yang bisa dihubungi |
| Status Domisili | **Tetap**, **Sementara**, atau **Mengungsi** |
| Alamat KTP | Alamat sesuai KTP |
| Alamat Domisili | Alamat tempat tinggal saat ini |
| Negara → Provinsi → Kota → Gerai | Pilih berurutan. Gerai hanya yang ada di wilayah kerja Anda |
| Kecamatan | Nama kecamatan |
| Kelurahan/Desa | Nama kelurahan/desa |

Kolom lain di bagian ini boleh dikosongkan: **Dusun/Lingkungan**, **RT**, **RW**, **Kode Pos**,
**Latitude**, dan **Longitude**.

### Bagian B: Tambahan Identitas (opsional)

Jenis Kelamin, Tempat Lahir, Tanggal Lahir, Agama, **NIK**, **No. KK**, **Status Perkawinan**
(Belum Menikah, Menikah, Cerai Hidup, Cerai Mati), dan **Status Kependudukan** (WNI/WNA).

### Bagian C: Tambahan Keluarga dan Tanggungan (opsional)

| Isian | Penjelasan |
|---|---|
| Nama Kepala Keluarga | Nama kepala keluarga |
| Hubungan dengan Kepala Keluarga | Diri Sendiri, Suami, Istri, Anak, Orang Tua, Lainnya |
| Jumlah Anggota Keluarga, Jumlah Tanggungan | Jumlah orang dalam keluarga dan yang ditanggung |
| Jumlah Anak, Anak Sekolah, Anak Putus Sekolah | Kondisi pendidikan anak |
| Jumlah Lansia, Penyandang Disabilitas, Anggota Tidak Bekerja | Kondisi anggota keluarga |
| Status Yatim/Piatu | Yatim, Piatu, Yatim Piatu, atau Tidak |

### Bagian D: Tambahan Pekerjaan dan Ekonomi (opsional)

| Kelompok | Isian |
|---|---|
| Pekerjaan | Pekerjaan (ketik untuk mencari, atau tambah pekerjaan baru), Pekerjaan Sampingan, Status Pekerjaan (Tetap, Kontrak, Harian, Tidak Bekerja), Nama Tempat Kerja, Bidang Usaha |
| Penghasilan | Penghasilan Utama, Penghasilan Tambahan, Penghasilan Pasangan, Penghasilan Anggota Keluarga Lain, Total Penghasilan Keluarga |
| Pengeluaran | Makanan, Pendidikan, Kesehatan, Tempat Tinggal, Transportasi |
| Utang & Aset | Jumlah Utang/Cicilan, Sumber Utang, Aset Produktif, Aset Nonproduktif |

> Semakin lengkap bagian C dan D, semakin mudah tim menilai kelayakan mustahik.

## 3. Mengunggah Foto

Tombol **Unggah** di bagian **Tambahan Identitas** baru aktif **setelah data disimpan**.

1. Klik **Unggah** pada foto yang diinginkan: **Foto Rumah/Lokasi**, **Foto Profil**, **Foto KTP**, atau **Foto KK**.
2. Pilih file **PDF, JPG, atau PNG**, maksimal **5 MB**.
3. Muncul pesan *"File berhasil diunggah."* Klik **Unduh** untuk melihat file yang sudah tersimpan.

## 4. Mengubah Mustahik

1. Klik **Edit** pada baris mustahik di tabel. Data tampil di form.
2. Ubah isian yang diperlukan, lalu klik **Simpan**.
3. Klik **Batal Edit** jika tidak jadi mengubah.

Anda tidak bisa memindahkan mustahik ke gerai di luar wilayah kerja Anda.

## 5. Mengubah Status Mustahik

- Klik **Nonaktifkan** jika mustahik tidak lagi menjadi penerima manfaat.
- Klik **Aktifkan** untuk mengaktifkannya kembali.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Simpan data Mustahik terlebih dahulu sebelum mengunggah foto/dokumen | Tombol unggah diklik sebelum data disimpan | Klik **Simpan** dulu |
| Gagal mengunggah file | Format atau ukuran file tidak sesuai | Gunakan PDF/JPG/PNG maksimal 5 MB |
| ... wajib diisi | Ada kolom di **Data Wajib** yang kosong | Lengkapi kolom yang disebutkan di pesan |
| Gerai tidak bisa dipilih | Gerai berada di luar wilayah kerja Anda | Hubungi administrator |
