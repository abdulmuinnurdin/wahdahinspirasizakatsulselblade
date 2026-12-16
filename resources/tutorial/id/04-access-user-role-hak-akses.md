# Akses: Pengguna, Peran, dan Hak Akses

Menu **Akses** dipakai administrator untuk mengatur **siapa** bisa masuk, **apa** yang boleh
dikerjakan, dan **di wilayah mana**.

> **Siapa yang bisa memakai:** administrator (umumnya peran **super-admin**).

Urutan kerja yang disarankan saat menyiapkan pengguna baru:

1. **Peran**: buat peran dan pilih izin aksesnya (cukup sekali di awal).
2. **Pengguna**: buat akun masuk.
3. **Hak Akses Pengguna**: berikan peran dan wilayah kerja (cakupan) ke pengguna tersebut.

> Untuk Amil, akun masuk bisa langsung dibuat dari menu **Data → Amil → Tambah Amil**. Lihat
> bab **Data Amil**.

## 1. Peran

**Cara membuka:** *Sidebar → Akses → Peran*

Peran adalah kumpulan izin akses, misalnya peran "Admin Gerai" boleh melihat dan menambah
Donatur, tetapi tidak boleh mengubah Data Master.

### Membuat peran

1. Isi **Nama Peran** di form **Tambah Peran**.
2. Klik **Simpan**.

### Mengatur izin akses peran

1. Di tabel **Daftar Peran**, klik **Ubah Izin Akses** pada peran yang diinginkan.
2. Muncul daftar izin akses yang dikelompokkan per modul. Klik tanda panah untuk membuka sebuah kelompok.
3. Centang izin akses yang boleh dimiliki peran ini. Contoh nama izin akses:
   - `donatur.view`: melihat data donatur
   - `donatur.create`: menambah donatur
   - `donatur.update`: mengubah donatur
   - `donatur.manage`: mengelola penuh (termasuk ubah status)
   - `program-disbursement.approve`: menyetujui SPP
4. Klik **Simpan**. Muncul pesan *"Izin akses berhasil disimpan."*

Kolom **Jumlah Izin Akses** di tabel menunjukkan berapa izin akses yang dimiliki peran.

### Mengubah nama atau menghapus peran

- Klik **Ubah** untuk mengganti nama peran, lalu **Perbarui**.
- Klik **Hapus** untuk menghapus peran, lalu konfirmasi **Yakin Hapus?**. Pengguna yang memakai peran ini akan kehilangan hak aksesnya.

## 2. Pengguna

**Cara membuka:** *Sidebar → Akses → Pengguna*

### Membuat pengguna

1. Isi **Nama**, **Email**, dan **Kata Sandi** di form **Tambah Pengguna**.
2. Klik **Simpan**.
3. Beritahukan email dan kata sandi awal kepada pengguna, lalu minta mereka mengganti kata sandi lewat halaman Profil.

Aplikasi tidak menyediakan pendaftaran mandiri, jadi semua akun dibuat dari sini (atau dari
menu Amil).

### Mengubah pengguna

1. Klik **Ubah** pada baris pengguna.
2. Ubah Nama atau Email. Kolom **Kata Sandi** dikosongkan saja jika tidak ingin mengganti kata sandi.
3. Klik **Perbarui**.

### Menghapus pengguna

Klik **Hapus**, lalu konfirmasi **Yakin Hapus?**. Pengguna tersebut tidak bisa masuk lagi.

Kolom **Peran** di tabel menunjukkan peran yang sudah dimiliki pengguna.

## 3. Hak Akses Pengguna

**Cara membuka:** *Sidebar → Akses → Hak Akses Pengguna*

Di halaman ini Anda memberikan **peran** dan **cakupan akses** (wilayah kerja) kepada pengguna.

### Memilih pengguna

1. Ketik nama atau email di kotak **Cari di halaman ini**.
2. Klik pengguna yang dimaksud. Setiap pengguna ditandai label peran dan cakupannya, atau **Belum ada peran** / **Belum ada cakupan**.

### Memberikan atau mencabut peran

1. Di bagian **Peran**, pilih peran di daftar **-- pilih peran --**.
2. Klik **Tetapkan**. Muncul pesan *"Peran berhasil ditetapkan."*
3. Untuk mencabut, klik **Cabut** di samping peran yang ingin dihapus.

### Menambah cakupan akses (wilayah kerja)

1. Di bagian **Cakupan Akses**, pilih **Tingkat Akses**:

   | Tingkat Akses | Arti |
   |---|---|
   | **All Organization** | Boleh mengakses seluruh data lembaga |
   | **Country** | Satu negara beserta semua wilayah di bawahnya |
   | **Province** | Satu provinsi beserta semua kota dan gerai di bawahnya |
   | **Local (City/Outlet)** | Satu kota atau satu gerai saja |

2. Jika level bukan **All Organization**, pilih **Unit Organisasi** yang dimaksud.
3. Isi tanggal **Mulai** dan **Berakhir** jika akses ini hanya berlaku sementara. Kosongkan jika berlaku tanpa batas.
4. Klik **Simpan**. Muncul pesan *"Cakupan akses berhasil ditambahkan."*

Cakupan yang sudah ada tampil di tabel. Anda bisa **Nonaktifkan**, **Aktifkan**, atau **Hapus**
cakupan tersebut.

> **Penting:** pengguna yang punya peran tetapi **belum punya cakupan** tidak akan melihat data
> berbasis wilayah (Donatur, Mustahik, dll). Pastikan setiap pengguna punya peran **dan** cakupan.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Email sudah digunakan | Email sudah terdaftar di pengguna lain | Gunakan email lain, atau cari pengguna lama di tabel |
| Gagal menetapkan peran | Peran sudah dimiliki pengguna atau koneksi terputus | Muat ulang halaman, lalu periksa daftar peran pengguna |
| Gagal menambah cakupan akses | Unit Organisasi belum dipilih atau tanggal Berakhir lebih awal dari Mulai | Lengkapi pilihan dan periksa tanggal |
