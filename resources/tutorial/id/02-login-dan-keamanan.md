# Masuk dan Keamanan Akun

Bab ini menjelaskan cara masuk ke aplikasi, cara mengatasi lupa kata sandi, dan cara
mengaktifkan **Verifikasi Dua Langkah (2FA)** supaya akun Anda lebih aman.

> **Siapa yang bisa memakai:** semua pengguna. Akun dibuatkan oleh administrator. Aplikasi
> ini tidak menyediakan pendaftaran mandiri.

## 1. Masuk ke Aplikasi

1. Buka alamat aplikasi di browser.
2. Isi **Alamat Email** dengan email akun Anda.
3. Isi **Kata Sandi**.
4. Centang **Ingat Saya** jika Anda memakai komputer pribadi, supaya tidak perlu masuk ulang setiap kali membuka aplikasi. Jangan centang di komputer umum atau milik bersama.
5. Klik tombol **Masuk**.
6. Jika berhasil, Anda akan diarahkan ke halaman **Dasbor**.

> **Masuk pertama kali:** jika muncul halaman yang meminta verifikasi email, buka kotak
> masuk email Anda, lalu klik tautan verifikasi yang dikirim aplikasi. Setelah itu masuk
> kembali.

## 2. Lupa Kata Sandi

1. Di halaman masuk, klik tautan **Kata Sandi** pada tulisan *"Lupa Kata Sandi"* di bagian bawah.
2. Isi alamat email akun Anda, lalu kirim.
3. Buka email Anda, lalu klik tautan atur ulang kata sandi.
4. Masukkan kata sandi baru dua kali, lalu simpan.
5. Masuk dengan kata sandi baru.

## 3. Masuk dengan Verifikasi Dua Langkah (2FA)

Jika 2FA sudah aktif di akun Anda, setelah mengisi email dan kata sandi akan muncul halaman
**Verifikasi Dua Langkah**.

1. Isi **Kode Verifikasi** (6 digit):
   - Jika memakai **Aplikasi Autentikator**, buka aplikasi tersebut di HP lalu salin kode yang tampil untuk aplikasi ini.
   - Jika memakai **Kode via Email**, buka email Anda dan salin kode yang dikirim. Jika email belum masuk, klik **Kirim ulang kode**.
2. Klik **Masuk**.

**Tidak bisa mengakses HP atau email?**

1. Klik **Gunakan kode pemulihan**.
2. Masukkan salah satu kode pemulihan yang Anda simpan saat mengaktifkan 2FA (format `XXXX-XXXX`).
3. Klik **Masuk**.

Setiap kode pemulihan hanya bisa dipakai **satu kali**.

## 4. Mengaktifkan Verifikasi Dua Langkah (2FA)

1. Klik ikon orang di pojok kanan atas, lalu pilih **Profil**.
2. Cari bagian **Verifikasi Dua Langkah (2FA)**.
3. Pilih salah satu metode:

### a. Lewat Aplikasi Autentikator (disarankan)

1. Klik **Aktifkan via Aplikasi Autentikator**.
2. Buka aplikasi Google Authenticator (atau aplikasi sejenis) di HP, lalu scan QR code yang tampil.
   Jika tidak bisa scan, masukkan kode teks yang tampil di bawah QR code secara manual.
3. Masukkan 6 digit kode yang muncul di aplikasi ke kolom **Masukkan kode untuk konfirmasi**.
4. Klik **Konfirmasi & Aktifkan**.

### b. Lewat Email

1. Klik **Aktifkan via Email**.
2. Buka email Anda, lalu salin kode verifikasi yang dikirim.
3. Masukkan kode ke kolom **Masukkan kode untuk konfirmasi**.
4. Klik **Konfirmasi & Aktifkan**.

Setelah 2FA aktif, aplikasi menampilkan **Kode Pemulihan**. **Salin dan simpan di tempat yang
aman** (misalnya dicatat di buku atau aplikasi pengelola kata sandi). Kode ini **tidak akan ditampilkan
lagi**.

## 5. Membuat Ulang Kode Pemulihan

Lakukan ini jika kode pemulihan Anda hilang atau sudah hampir habis terpakai.

1. Buka **Profil** → bagian **Verifikasi Dua Langkah (2FA)**.
2. Klik **Buat Ulang Kode Pemulihan**, lalu konfirmasi.
3. Simpan kode yang baru. Kode lama otomatis tidak berlaku lagi.

## 6. Keluar dari Aplikasi

Klik ikon **power** di pojok kanan atas, atau klik ikon orang lalu pilih **Keluar**.
Selalu logout jika Anda memakai komputer bersama.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Email atau kata sandi tidak sesuai dengan data kami | Salah ketik email atau kata sandi | Periksa kembali, pastikan tombol Caps Lock tidak aktif. Jika tetap gagal, pakai **Lupa Kata Sandi** |
| Terlalu banyak percobaan masuk. Coba lagi dalam ... detik | Gagal masuk berkali-kali dalam waktu singkat | Tunggu beberapa menit, lalu coba lagi |
| Kode verifikasi tidak valid atau sudah tidak berlaku | Kode salah atau sudah kedaluwarsa | Masukkan kode terbaru. Untuk kode email, klik **Kirim ulang kode** |
| Diminta verifikasi email | Email akun belum diverifikasi | Klik tautan verifikasi di email Anda |
