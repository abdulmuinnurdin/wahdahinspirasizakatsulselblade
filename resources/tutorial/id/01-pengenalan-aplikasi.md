# Pengenalan Aplikasi

Portal **WIZ Sulsel** adalah aplikasi internal untuk mengelola data lembaga zakat: data Amil
(pengurus), Donatur, Mustahik (penerima manfaat), Program dan pencairan dana, struktur
organisasi, serta kepegawaian (cuti dan absensi).

Bab ini menjelaskan tampilan layar dan cara kerja yang **sama di hampir semua menu**. Baca bab
ini lebih dulu supaya bab-bab berikutnya lebih mudah diikuti.

## 1. Tampilan Layar

| Bagian | Letak | Fungsi |
|---|---|---|
| **Sidebar** (menu samping) | Kiri | Daftar menu aplikasi. Klik nama grup (mis. **Data Master**) untuk membuka submenunya |
| **Foto & nama Anda** | Atas sidebar | Klik untuk membuka halaman **Profil** |
| **Navbar** (bilah atas) | Atas | Tombol layar penuh, tutorial, bahasa, menu akun, dan logout |
| **Judul halaman** | Di bawah navbar | Nama menu yang sedang dibuka beserta penjelasan singkat |
| **Area kerja** | Tengah | Form dan tabel data |

Ikon di navbar, dari kiri ke kanan:

- **Layar penuh**: membesarkan aplikasi memenuhi layar. Klik lagi untuk kembali.
- **Tutorial** (ikon buku): membuka panduan ini di tab baru.
- **Bendera**: mengganti bahasa tampilan (Bahasa Indonesia / English).
- **Ikon orang**: membuka menu **Profil** dan **Keluar**.
- **Ikon power**: keluar dari aplikasi (logout).

## 2. Urutan Menu di Sidebar

Menu yang tampil mengikuti izin akses peran Anda. Kalau sebuah menu tidak terlihat, minta admin menambahkan izinnya.

| Menu | Isi | Bab |
|---|---|---|
| **Dasbor** | Halaman awal setelah masuk | Dasbor dan Profil |
| **Akses** | Pengguna, Peran, Hak Akses Pengguna | Akses: Pengguna, Peran, dan Hak Akses |
| **Data Master** | Data acuan: wilayah, gerai, unit organisasi, jabatan, dll | Data Master |
| **Program** | Target Tahunan, Program, Kampanye, SPP & Persetujuan, data acuan program | Program |
| **Administrasi** | Jejak Audit (riwayat perubahan data) | Administrasi: Jejak Audit |
| **Data** | Amil, Donatur, Mustahik | Data Amil, Data Donatur, Data Mustahik |
| **SDM** | Pengajuan Cuti, Jenis Cuti, Absensi | SDM: Cuti dan Absensi |

> **Menu tampil tetapi data tidak muncul atau tombol gagal?** Semua pengguna melihat menu yang
> sama, tetapi isi dan aksinya dibatasi oleh **hak akses** Anda. Jika muncul pesan gagal
> memuat atau tidak diizinkan, hubungi administrator untuk meminta akses.

## 3. Pola Halaman: Form + Tabel

Sebagian besar menu (Data Master, Akses, Program, SDM) memakai pola yang sama:

- **Kiri: form "Tambah ..."** untuk mengisi data baru.
- **Kanan: tabel "Daftar ..."** berisi data yang sudah tersimpan, lengkap dengan kotak pencarian.

### Menambah data

1. Isi kolom di form **Tambah ...**. Kolom bertanda wajib harus diisi.
2. Klik **Simpan**.
3. Muncul notifikasi hijau di pojok layar, misalnya *"Negara berhasil disimpan."*, dan data langsung masuk ke tabel.

### Mengubah data

1. Di tabel, klik tombol **Ubah** pada baris yang ingin diubah.
2. Data masuk ke form di sebelah kiri dan judul form berubah menjadi **Ubah ...**.
3. Ubah isinya, lalu klik **Perbarui**.
4. Jika batal mengubah, klik **Batal Ubah**. Form kembali ke mode tambah.

### Mengaktifkan dan menonaktifkan data

Data acuan (Data Master) **tidak dihapus**, tetapi dinonaktifkan supaya riwayat data lama tetap
utuh.

- Klik **Nonaktifkan** untuk menyembunyikan data dari pilihan di form lain.
- Klik **Aktifkan** untuk memakainya kembali.

### Mencari data

Ketik kata kunci di kotak pencarian di atas tabel. Tabel menyaring otomatis saat Anda berhenti
mengetik. Jika data banyak, gunakan tombol nomor halaman di bawah tabel.

## 4. Filter Wilayah Berjenjang

Menu Amil, Donatur, dan Mustahik punya filter **Negara → Provinsi → Kota → Gerai**. Filter ini
berjenjang:

1. Pilih **Negara** lebih dulu. Pilihan **Provinsi** baru bisa diklik setelah negara dipilih.
2. Pilih **Provinsi**, lalu **Kota**, lalu **Gerai** (boleh berhenti di tingkat mana saja).
3. Isi kata kunci jika perlu, lalu klik **Cari**.
4. Klik **Atur Ulang Filter** untuk menghapus semua filter.

Pola berjenjang yang sama juga dipakai di form isian alamat (misalnya *"-- pilih negara
dahulu --"*).

## 5. Wilayah Kerja (Cakupan Akses)

Setiap pengguna punya **wilayah kerja** sesuai tugasnya, misalnya satu gerai, satu kota, atau
satu provinsi. Wilayah ini diatur administrator di menu **Akses → Hak Akses Pengguna**.

- Anda hanya melihat Donatur, Mustahik, dan data lain yang berada **di wilayah kerja Anda**.
- Anda **tidak bisa** memindahkan data ke gerai di luar wilayah kerja Anda.

## 6. Notifikasi

| Warna | Arti |
|---|---|
| Hijau | Berhasil, misalnya data tersimpan |
| Merah | Gagal. Baca pesannya. Biasanya ada kolom wajib yang kosong atau format yang salah |

## 7. Istilah

| Istilah | Arti |
|---|---|
| **Amil** | Pengurus/petugas zakat yang terdaftar di lembaga |
| **Donatur** | Pemberi donasi (muzakki/munfiq), bisa **Individu** atau **Institusi** |
| **Mustahik** | Penerima manfaat zakat |
| **Asnaf** | 8 golongan yang berhak menerima zakat |
| **Gerai** | Kantor layanan terkecil, berada di bawah sebuah kota |
| **Unit Organisasi** | Struktur lembaga: Pusat → Negara → Provinsi → Kota → Gerai |
| **Amanah** | Penugasan/jabatan seorang Amil di sebuah unit organisasi |
| **Keanggotaan** | Status keanggotaan aktif seorang Amil di lembaga |
| **SPP** | Surat Permintaan Pencairan dana kegiatan |
| **NPWZ** | Nomor Pokok Wajib Zakat |
| **Peran** | Kumpulan hak akses (izin akses), misalnya "Admin Gerai" |
| **Cakupan Akses** | Wilayah kerja yang boleh diakses seorang pengguna |
