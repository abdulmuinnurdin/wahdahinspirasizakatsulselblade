# Data Amil

Menu **Amil** berisi profil lengkap pengurus/petugas zakat: data akun, data pribadi, alamat,
keluarga, pendidikan, sertifikasi, dokumen, dan amanah (penugasan) di lembaga.

> **Siapa yang bisa memakai:** pengguna dengan permission `amil.view` (melihat),
> `amil.create` (menambah), `amil.update` (mengubah), dan `membership.*` / `assignment.*`
> untuk mengatur keanggotaan dan amanah.

**Cara membuka:** *Sidebar → Data → Amil*

## 1. Melihat dan Mencari Amil

1. Gunakan filter **Negara → Provinsi → Kota → Outlet** (berjenjang) jika ingin menyaring berdasarkan wilayah.
2. Ketik nama atau kode di kotak **Cari nama atau code Amil...**.
3. Klik **Cari**. Klik **Reset Filter** untuk menghapus filter.

Kolom **Status** menunjukkan **Aktif** jika Amil memiliki membership yang masih berjalan.

Tombol di setiap baris:

- **Detail**: melihat profil lengkap (hanya baca).
- **Edit**: mengubah data Amil.
- **Akhiri Membership**: mengakhiri keanggotaan Amil (lihat bagian 4).

## 2. Menambah Amil

Klik **Tambah Amil** di atas tabel. Form terdiri dari tiga langkah.

### Langkah 1: Akun

| Isian | Wajib? | Penjelasan |
|---|---|---|
| Kode | Ya | Kode unik Amil |
| Nama Lengkap | Ya | Nama sesuai identitas |
| Email | Ya | Dipakai untuk login. Tidak boleh sama dengan user lain |
| Password | Ya | Minimal 8 karakter |
| Konfirmasi Password | Ya | Ulangi password yang sama |

Klik **Lanjut**.

### Langkah 2: Profil

Isi **Telepon**, **Tempat Lahir**, **Tanggal Lahir**, dan **Tanggal Mulai** (mulai bergabung).
Semua kolom di langkah ini boleh dikosongkan. Klik **Lanjut**.

### Langkah 3: Role & Scope

Langkah ini **opsional** dan bisa dilengkapi nanti lewat menu **Access → Hak Akses Pengguna**.

1. Pilih **Role**, misalnya Admin Gerai.
2. Pilih **Access Level** dan **Unit Organisasi** sebagai wilayah kerja Amil.
3. Klik **Simpan**.

Akun login Amil langsung dibuat. Beritahukan email dan password awal kepada Amil yang
bersangkutan.

## 3. Mengubah Data Amil

Klik **Edit** pada baris Amil. Bagian atas halaman menampilkan ringkasan: nama, email, role,
scope akses, amanah, dan tanggal aktif. Data lengkap dibagi ke dalam beberapa tab:

### Tab Profil

1. Ubah **Kode**, **Nama Lengkap**, **Telepon**, **Tempat Lahir**, **Tanggal Lahir**, atau **Tanggal Mulai**.
2. Klik **Simpan**.

**Reset password Amil** (misalnya Amil lupa password):

1. Di bagian **Reset Password**, isi **Password Baru** dan **Konfirmasi Password** (minimal 8 karakter).
2. Klik **Reset Password**, lalu konfirmasi.
3. Amil harus login ulang dengan password baru.

### Tab Alamat

1. Isi **Jenis Alamat**, **Alamat**, dan **Kode Pos**.
2. Centang **Utama** jika ini alamat utama.
3. Klik **Tambah**.

### Tab Keluarga

Tambahkan anggota keluarga beserta **Hubungan**: Istri, Anak, Orang Tua, atau Saudara.

### Tab Pendidikan

Tambahkan riwayat pendidikan: **Tingkat Pendidikan**, **Institusi**, dan **Tahun Lulus**.

### Tab Sertifikasi & Pelatihan

- **Sertifikasi**: Nama Sertifikasi, Penerbit, Nomor Sertifikat, Tanggal Terbit, Kadaluarsa.
- **Pelatihan**: Nama Pelatihan, Penyelenggara, Tanggal Mulai, Tanggal Selesai.

Jika diisi tanggal **Kadaluarsa**, aplikasi mengirim email pengingat menjelang tanggal tersebut.

### Tab Dokumen

1. Pilih **Jenis Dokumen**.
2. Klik **Unggah Dokumen**, lalu pilih file **PDF, JPG, atau PNG**, maksimal **5 MB**.
3. Untuk dokumen berupa foto, klik **Jadikan Avatar** untuk memakainya sebagai foto profil Amil.

### Tab Amanah Di WIZ

Amanah adalah penugasan/jabatan Amil di sebuah unit organisasi.

> Amil harus memiliki **membership aktif** sebelum bisa diberi amanah.

**Menambah amanah:**

1. Klik **Tambah Amanah**.
2. Pilih **Unit Organisasi** dan **Posisi** (jabatan), lalu isi tanggal **Mulai**.
3. Simpan.

**Mengatur amanah:**

- **Jadikan Utama**: menandai amanah ini sebagai amanah utama Amil.
- **Akhiri**: mengakhiri amanah. Isi **Alasan** (wajib), lalu klik **Konfirmasi**.

## 4. Membership (Keanggotaan)

Membership menandai mulai aktifnya seorang Amil di lembaga. Tombolnya ada di ringkasan bagian
atas halaman Edit.

- **Buat Membership**: mengaktifkan keanggotaan Amil.
- **Akhiri Membership**: mengakhiri keanggotaan.

> **Perhatian:** saat membership diakhiri, **seluruh amanah, jabatan kepegawaian, dan hak
> akses (role & scope)** Amil ikut diakhiri atau dicabut otomatis, sehingga Amil tidak bisa
> lagi mengakses data. Pastikan sebelum mengonfirmasi.

## 5. Melihat Detail Amil

Klik **Detail** pada baris Amil untuk melihat seluruh data (profil, alamat, keluarga,
pendidikan, sertifikasi & pelatihan, amanah, dokumen) dalam satu halaman tanpa bisa mengubah.
Klik **Edit** di halaman ini untuk berpindah ke mode ubah.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Email sudah digunakan | Email sudah dipakai user lain | Gunakan email lain |
| Password minimal 8 karakter | Password terlalu pendek | Gunakan minimal 8 karakter |
| Konfirmasi password tidak sama | Password dan konfirmasi berbeda | Ketik ulang keduanya |
| Amil harus memiliki membership aktif sebelum menambahkan amanah | Membership belum dibuat atau sudah berakhir | Klik **Buat Membership** lebih dulu |
| Alasan wajib diisi | Mengakhiri amanah tanpa alasan | Isi kolom **Alasan** |
