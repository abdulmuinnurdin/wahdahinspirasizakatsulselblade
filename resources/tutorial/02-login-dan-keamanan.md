# Login dan Keamanan Akun

Bab ini menjelaskan cara masuk (login) ke aplikasi, cara mengatasi lupa password, dan cara
mengaktifkan **Verifikasi Dua Langkah (2FA)** supaya akun Anda lebih aman.

> **Siapa yang bisa memakai:** semua pengguna. Akun dibuatkan oleh administrator. Aplikasi
> ini tidak menyediakan pendaftaran mandiri.

## 1. Login ke Aplikasi

1. Buka alamat aplikasi di browser.
2. Isi **Alamat Email** dengan email akun Anda.
3. Isi **Password**.
4. Centang **Ingat Saya** jika Anda memakai komputer pribadi, supaya tidak perlu login ulang setiap kali membuka aplikasi. Jangan centang di komputer umum atau milik bersama.
5. Klik tombol **Login**.
6. Jika login berhasil, Anda akan masuk ke halaman **Dasbor**.

> **Login pertama kali:** jika muncul halaman yang meminta verifikasi email, buka kotak
> masuk email Anda, lalu klik tautan verifikasi yang dikirim aplikasi. Setelah itu login
> kembali.

## 2. Lupa Password

1. Di halaman login, klik tautan **Password** pada tulisan *"Lupa Password"* di bagian bawah.
2. Isi alamat email akun Anda, lalu kirim.
3. Buka email Anda, lalu klik tautan reset password.
4. Masukkan password baru dua kali, lalu simpan.
5. Login dengan password baru.

## 3. Login dengan Verifikasi Dua Langkah (2FA)

Jika 2FA sudah aktif di akun Anda, setelah mengisi email dan password akan muncul halaman
**Verifikasi Dua Langkah**.

1. Isi **Kode Verifikasi** (6 digit):
   - Jika memakai **Aplikasi Authenticator**, buka aplikasi tersebut di HP lalu salin kode yang tampil untuk aplikasi ini.
   - Jika memakai **Kode via Email**, buka email Anda dan salin kode yang dikirim. Jika email belum masuk, klik **Kirim ulang kode**.
2. Klik **Login**.

**Tidak bisa mengakses HP atau email?**

1. Klik **Gunakan recovery code**.
2. Masukkan salah satu recovery code yang Anda simpan saat mengaktifkan 2FA (format `XXXX-XXXX`).
3. Klik **Login**.

Setiap recovery code hanya bisa dipakai **satu kali**.

## 4. Mengaktifkan Verifikasi Dua Langkah (2FA)

1. Klik ikon orang di pojok kanan atas, lalu pilih **Profile**.
2. Cari bagian **Verifikasi Dua Langkah (2FA)**.
3. Pilih salah satu metode:

### a. Lewat Aplikasi Authenticator (disarankan)

1. Klik **Aktifkan via Aplikasi Authenticator**.
2. Buka aplikasi Google Authenticator (atau aplikasi sejenis) di HP, lalu scan QR code yang tampil.
   Jika tidak bisa scan, masukkan kode teks yang tampil di bawah QR code secara manual.
3. Masukkan 6 digit kode yang muncul di aplikasi ke kolom **Masukkan kode untuk konfirmasi**.
4. Klik **Konfirmasi & Aktifkan**.

### b. Lewat Email

1. Klik **Aktifkan via Email**.
2. Buka email Anda, lalu salin kode verifikasi yang dikirim.
3. Masukkan kode ke kolom **Masukkan kode untuk konfirmasi**.
4. Klik **Konfirmasi & Aktifkan**.

Setelah 2FA aktif, aplikasi menampilkan **Recovery Codes**. **Salin dan simpan di tempat yang
aman** (misalnya dicatat di buku atau password manager). Kode ini **tidak akan ditampilkan
lagi**.

## 5. Membuat Ulang Recovery Codes

Lakukan ini jika recovery code Anda hilang atau sudah hampir habis terpakai.

1. Buka **Profile** → bagian **Verifikasi Dua Langkah (2FA)**.
2. Klik **Buat Ulang Recovery Codes**, lalu konfirmasi.
3. Simpan kode yang baru. Kode lama otomatis tidak berlaku lagi.

## 6. Logout

Klik ikon **power** di pojok kanan atas, atau klik ikon orang lalu pilih **Logout**.
Selalu logout jika Anda memakai komputer bersama.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| Email atau password tidak sesuai dengan data kami | Salah ketik email atau password | Periksa kembali, pastikan tombol Caps Lock tidak aktif. Jika tetap gagal, pakai **Lupa Password** |
| Terlalu banyak percobaan login. Coba lagi dalam ... detik | Gagal login berkali-kali dalam waktu singkat | Tunggu beberapa menit, lalu coba lagi |
| Kode verifikasi tidak valid atau sudah tidak berlaku | Kode salah atau sudah kedaluwarsa | Masukkan kode terbaru. Untuk kode email, klik **Kirim ulang kode** |
| Diminta verifikasi email | Email akun belum diverifikasi | Klik tautan verifikasi di email Anda |
