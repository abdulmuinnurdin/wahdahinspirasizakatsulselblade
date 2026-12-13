# Access: User, Role, dan Hak Akses

Menu **Access** dipakai administrator untuk mengatur **siapa** bisa login, **apa** yang boleh
dikerjakan, dan **di wilayah mana**.

> **Siapa yang bisa memakai:** administrator (umumnya role **super-admin**).

Urutan kerja yang disarankan saat menyiapkan pengguna baru:

1. **Role**: buat role dan pilih permission-nya (cukup sekali di awal).
2. **User**: buat akun login.
3. **Hak Akses Pengguna**: berikan role dan wilayah kerja (scope) ke user tersebut.

> Untuk Amil, akun login bisa langsung dibuat dari menu **Data → Amil → Tambah Amil**. Lihat
> bab **Data Amil**.

## 1. Role

**Cara membuka:** *Sidebar → Access → Role*

Role adalah kumpulan permission, misalnya role "Admin Gerai" boleh melihat dan menambah
Donatur, tetapi tidak boleh mengubah Data Master.

### Membuat role

1. Isi **Nama Role** di form **Tambah Role**.
2. Klik **Simpan**.

### Mengatur permission role

1. Di tabel **Daftar Role**, klik **Edit Permission** pada role yang diinginkan.
2. Muncul daftar permission yang dikelompokkan per modul. Klik tanda panah untuk membuka sebuah kelompok.
3. Centang permission yang boleh dimiliki role ini. Contoh nama permission:
   - `donatur.view`: melihat data donatur
   - `donatur.create`: menambah donatur
   - `donatur.update`: mengubah donatur
   - `donatur.manage`: mengelola penuh (termasuk ubah status)
   - `program-disbursement.approve`: menyetujui SPP
4. Klik **Simpan**. Muncul pesan *"Permission berhasil disimpan."*

Kolom **Jumlah Permission** di tabel menunjukkan berapa permission yang dimiliki role.

### Mengubah nama atau menghapus role

- Klik **Edit** untuk mengganti nama role, lalu **Update**.
- Klik **Hapus** untuk menghapus role, lalu konfirmasi **Yakin Hapus?**. Pengguna yang memakai role ini akan kehilangan hak aksesnya.

## 2. User

**Cara membuka:** *Sidebar → Access → User*

### Membuat user

1. Isi **Nama**, **Email**, dan **Password** di form **Tambah User**.
2. Klik **Simpan**.
3. Beritahukan email dan password awal kepada pengguna, lalu minta mereka mengganti password lewat halaman Profile.

Aplikasi tidak menyediakan pendaftaran mandiri, jadi semua akun dibuat dari sini (atau dari
menu Amil).

### Mengubah user

1. Klik **Edit** pada baris user.
2. Ubah Nama atau Email. Kolom **Password** dikosongkan saja jika tidak ingin mengganti password.
3. Klik **Update**.

### Menghapus user

Klik **Hapus**, lalu konfirmasi **Yakin Hapus?**. User tersebut tidak bisa login lagi.

Kolom **Role** di tabel menunjukkan role yang sudah dimiliki user.

## 3. Hak Akses Pengguna

**Cara membuka:** *Sidebar → Access → Hak Akses Pengguna*

Di halaman ini Anda memberikan **role** dan **scope akses** (wilayah kerja) kepada user.

### Memilih user

1. Ketik nama atau email di kotak **Cari di halaman ini**.
2. Klik user yang dimaksud. Setiap user ditandai label role dan scope-nya, atau **Belum ada role** / **Belum ada scope**.

### Memberikan atau mencabut role

1. Di bagian **Role**, pilih role di daftar **-- pilih role --**.
2. Klik **Assign**. Muncul pesan *"Role berhasil di-assign."*
3. Untuk mencabut, klik **Cabut** di samping role yang ingin dihapus.

### Menambah scope akses (wilayah kerja)

1. Di bagian **Access Scope**, pilih **Access Level**:

   | Access Level | Arti |
   |---|---|
   | **All Organization** | Boleh mengakses seluruh data lembaga |
   | **Country** | Satu negara beserta semua wilayah di bawahnya |
   | **Province** | Satu provinsi beserta semua kota dan gerai di bawahnya |
   | **Local (City/Outlet)** | Satu kota atau satu gerai saja |

2. Jika level bukan **All Organization**, pilih **Unit Organisasi** yang dimaksud.
3. Isi tanggal **Mulai** dan **Berakhir** jika akses ini hanya berlaku sementara. Kosongkan jika berlaku tanpa batas.
4. Klik **Simpan**. Muncul pesan *"Access scope berhasil ditambahkan."*

Scope yang sudah ada tampil di tabel. Anda bisa **Nonaktifkan**, **Aktifkan**, atau **Hapus**
scope tersebut.

> **Penting:** user yang punya role tetapi **belum punya scope** tidak akan melihat data
> berbasis wilayah (Donatur, Mustahik, dll). Pastikan setiap user punya role **dan** scope.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Email sudah digunakan | Email sudah terdaftar di user lain | Gunakan email lain, atau cari user lama di tabel |
| Gagal assign role | Role sudah dimiliki user atau koneksi terputus | Muat ulang halaman, lalu periksa daftar role user |
| Gagal menambah access scope | Unit Organisasi belum dipilih atau tanggal Berakhir lebih awal dari Mulai | Lengkapi pilihan dan periksa tanggal |
