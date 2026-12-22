# Administrasi: Jejak Audit

**Jejak Audit** mencatat riwayat perubahan data penting: **siapa** mengubah, **apa** yang
diubah, dan **kapan**. Gunakan menu ini untuk menelusuri perubahan data yang mencurigakan atau
tidak sengaja.

> **Siapa yang bisa memakai:** pengguna dengan izin akses `audit-log.view`, umumnya
> administrator dan pimpinan.

**Cara membuka:** *Sidebar → Administrasi → Jejak Audit*

## 1. Membaca Tabel Jejak Audit

| Kolom | Arti |
|---|---|
| **Waktu** | Kapan perubahan terjadi |
| **Pelaku** | Pengguna yang melakukan perubahan |
| **Peristiwa** | Jenis kejadian, misalnya `amil.created` (Amil ditambahkan) atau `donatur.updated` (Donatur diubah) |
| **Modul** | Jenis data yang berubah |
| **Subjek** | Data yang berubah, misalnya nama Amil atau Donatur |

Catatan Jejak Audit **tidak bisa diubah atau dihapus** dari aplikasi.

## 2. Mencari Riwayat Perubahan

1. Isi filter yang dibutuhkan:
   - **Cari nama pelaku/subjek atau ID**: misalnya nama Donatur yang datanya berubah.
   - **Saring peristiwa**: misalnya `donatur.updated`.
   - **Dari Tanggal** dan **Sampai Tanggal**: rentang waktu kejadian.
2. Klik tombol cari (ikon kaca pembesar).

## 3. Melihat Detail Perubahan

1. Klik **Detail** pada baris yang ingin diperiksa.
2. Bandingkan dua kolom berikut:
   - **Nilai Sebelum**: isi data sebelum diubah.
   - **Nilai Sesudah**: isi data setelah diubah.
3. Jika perubahan disertai alasan (misalnya saat mengakhiri amanah Amil), alasannya tampil di **Alasan**.

Hanya kolom yang **berubah** yang ditampilkan. Data sensitif tertentu disamarkan.

## 4. Melihat Arsip

Log yang lebih tua dari masa retensi (bawaan 365 hari) dipindah ke arsip setiap hari.

1. Pada pilihan sumber data di atas filter, ganti **Data aktif** menjadi **Arsip**.
2. Filter tanggal dikosongkan; isi **Dari Tanggal** dan **Sampai Tanggal** untuk mempersempit hasil.
3. **Export Excel** ikut membaca arsip selama **Arsip** dipilih (rentang tanggal tetap maksimal 31 hari).

Arsip memakai batas organisasi dan penyamaran data sensitif yang sama dengan data aktif.

## Contoh Penggunaan

> Alamat seorang Donatur tiba-tiba berbeda dari biasanya.
>
> 1. Ketik nama Donatur di kotak pencarian, lalu cari.
> 2. Klik **Detail** pada event `donatur.updated` terbaru.
> 3. Lihat **Nilai Sebelum** untuk mengetahui alamat lama, dan **Pelaku** untuk mengetahui siapa yang mengubah.
