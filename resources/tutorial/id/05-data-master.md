# Data Master

**Data Master** berisi data acuan yang dipakai sebagai pilihan di menu lain, misalnya daftar
provinsi di form Donatur atau daftar jabatan di form Amil. Isi Data Master **sebelum** mulai
menginput data operasional.

> **Siapa yang bisa memakai:** administrator, atau pengguna dengan izin akses sesuai data,
> misalnya `country.create` untuk menambah Negara.

Semua submenu memakai pola **form di kiri, tabel di kanan** yang dijelaskan di bab
**Pengenalan Aplikasi**: isi form lalu **Simpan**; klik **Ubah** lalu **Perbarui** untuk
mengubah; **Aktifkan/Nonaktifkan** untuk mengatur status. Data Master tidak dihapus,
cukup dinonaktifkan.

## 1. Daftar Submenu

**Cara membuka:** *Sidebar → Data Master → (nama submenu)*

| Submenu | Isian form | Dipakai di |
|---|---|---|
| **Negara** | Kode, Nama, Aktif | Provinsi, alamat Donatur/Mustahik |
| **Provinsi** | Negara, Kode, Nama, Aktif | Kota, alamat |
| **Kota** | Negara → Provinsi, Kode, Nama, Aktif | Gerai, alamat |
| **Gerai** | Negara → Provinsi → Kota, Kode, Nama, Aktif | Gerai Donatur/Mustahik |
| **Unit Organisasi** | Tipe Unit, Nama, Kode, Induk, Aktif, Logo | Struktur lembaga, cakupan akses, Program, SPP |
| **Jabatan** | Kode, Nama, Aktif, Level Unit yang Diizinkan | Amanah Amil |
| **Jenis Hubungan Kerja** | Kode, Nama, Aktif | Kepegawaian Amil |
| **Tingkat Pendidikan** | Kode, Nama, Urutan, Aktif | Pendidikan Amil, Donatur |
| **Jenis Dokumen** | Kode, Nama, Aktif | Dokumen Amil |
| **Jenis Donatur** | Nama, Aktif | Form Donatur. Isi awal: Individu, Institusi, Masjid, Toko/Warung. Kotak Amal hanya bisa dititipkan ke jenis selain Individu |
| **Kategori Donatur** | Nama, Aktif | Form Donatur (boleh lebih dari satu) dan Form Program. Isi awal: Zakat, Infaq Tidak Terikat, Infaq Terikat. Ketiganya dipakai sebagai Jenis Dana transaksi penghimpunan, jadi bisa diganti nama tetapi tidak bisa dinonaktifkan |
| **Pekerjaan** | Nama, Pengusaha?, Aktif | Form Donatur dan Mustahik |
| **Bidang Usaha** | Nama, Aktif | Form Donatur dan Mustahik |
| **Metode Pembayaran** (submenu Penghimpunan) | Grup, Nama, Aktif | Transaksi penghimpunan. Grup: Tunai, E-Wallet/QRIS, Transfer Bank. Grup tidak bisa diubah setelah disimpan, dan Tunai tidak bisa ditambah maupun dinonaktifkan |
| **Rekening Penerimaan** (submenu Penghimpunan) | Metode, No. Rekening/ID Merchant, Atas Nama, Unit Pemilik, Aktif | Transaksi non-tunai. Hanya metode non-tunai. Daftar dibatasi unit dalam cakupan Anda. Transaksi sebuah unit boleh memakai rekening unit itu atau unit di atasnya. Metode dan unit tidak bisa diubah setelah disimpan |

Data acuan khusus Program (Klaster Program, Bidang Program, Kategori Asnaf, Sumber Dana, Jenis
Penyaluran) ada di menu **Program**. Lihat bab **Program**.

## 2. Urutan Pengisian Wilayah

Wilayah saling bergantung, jadi isi berurutan:

1. **Negara**, misalnya Indonesia.
2. **Provinsi**: pilih Negara, lalu isi provinsi, misalnya Sulawesi Selatan.
3. **Kota**: pilih Negara, lalu Provinsi, lalu isi kota/kabupaten.
4. **Gerai**: pilih Negara, Provinsi, lalu Kota, kemudian isi nama gerai.

Kolom berikutnya baru bisa dipilih setelah kolom sebelumnya terisi (*"-- pilih negara dahulu
--"*).

## 3. Unit Organisasi

Unit Organisasi menggambarkan struktur lembaga: **Pusat (Global) → Negara → Provinsi → Kota →
Gerai**. Struktur inilah yang menentukan wilayah kerja pengguna dan jalur persetujuan SPP.

### Menambah unit organisasi

1. Pilih **Tipe Unit**: Pusat (Global), Negara, Provinsi, Kota, atau Gerai.
2. Isi **Nama** dan **Kode**.
3. Untuk tipe selain Pusat, pilih **data wilayah** yang diwakili unit ini. Label isian berubah
   sesuai tipe: **Negara**, **Provinsi**, **Kota**, atau **Gerai**. Contohnya, unit tipe
   Gerai "Gerai Panakkukang" dihubungkan ke Gerai *Panakkukang*. Isian ini **wajib**, karena
   data Donatur dan Mustahik hanya terlihat oleh pengguna yang wilayah kerjanya mencakup
   Gerai tersebut.
4. Pilih **Induk**, yaitu unit satu tingkat di atasnya. Untuk unit paling atas, pilih **-- tanpa induk (root) --**.
5. Klik **Simpan**.

### Menambah logo

Logo baru bisa diunggah **setelah** unit organisasi tersimpan.

1. Klik **Ubah** pada unit organisasi di tabel.
2. Di bagian **Logo Organisasi**, klik **Ganti Logo**, lalu pilih file gambar.
3. Untuk menghapus, klik **Hapus Logo**, lalu konfirmasi.

## 4. Jabatan dan Level Unit yang Diizinkan

Saat menambah **Jabatan**, bagian **Level Unit yang Diizinkan** menentukan di level unit mana
jabatan itu boleh dipakai (Negara, Provinsi, Kota, Gerai).

- Centang level yang sesuai, misalnya jabatan "Kepala Gerai" hanya untuk level **Gerai**.
- **Kosongkan semua** agar jabatan bisa dipakai di semua level.

## 5. Pekerjaan dan Kolom "Pengusaha?"

Saat menambah **Pekerjaan**, centang **Pengusaha?** jika pekerjaan tersebut tergolong
wirausaha. Akibatnya, di form Donatur kolom **Bidang Usaha** menjadi wajib diisi untuk
pekerjaan ini.

## 6. Tingkat Pendidikan dan Urutan

Kolom **Urutan** mengatur urutan tampil di daftar pilihan, misalnya SD = 1, SMP = 2, SMA = 3.
Angka lebih kecil tampil lebih dulu.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Kode sudah digunakan | Kode yang sama sudah ada | Gunakan kode lain atau cari data lama di tabel |
| Tipe Unit wajib dipilih | Tipe Unit belum dipilih di form Unit Organisasi | Pilih Tipe Unit, baru pilih Induk |
| Data tidak muncul di pilihan form lain | Data dalam status Nonaktif | Klik **Aktifkan** pada data tersebut |
