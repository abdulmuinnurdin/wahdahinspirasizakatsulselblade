# Penghimpunan

Menu **Penghimpunan** mencatat semua donasi yang masuk: donasi langsung dari Donatur
(**Transaksi Program**) dan hasil penjemputan **Pundi Sedekah** serta **Kotak Amal**
(**Transaksi Zisco**). Setiap transaksi dimiliki satu unit. Unit di atasnya ikut melihat
transaksi unit di bawahnya.

> **Prinsip penting:** transaksi **tidak bisa diedit atau dihapus**. Kesalahan input
> diperbaiki lewat **Pengajuan Batal**, lalu transaksi dicatat ulang.

**Cara membuka:** *Sidebar → Penghimpunan*. Isinya:

| Grup | Menu | Untuk |
|---|---|---|
| Zisco | Pundi Sedekah, Kotak Amal, Jadwal Penjemputan | Celengan/kotak titipan dan penjemputannya |
| CRM | Donasi Program | Catat dan lihat Transaksi Program |
| (langsung) | Pengajuan Batal | Antrean keputusan pembatalan |
| Keuangan | Verifikasi Keuangan | Menandai transaksi yang sudah dicek Bendahara/Keuangan |

Sebelum mulai, pastikan Data Master **Metode Pembayaran** dan **Rekening Penerimaan** sudah diisi
(lihat bab Data Master).

## 1. Mencatat Transaksi Program

> **Izin:** `donation-transaction.create`. Untuk memilih Donatur, metode, dan rekening Anda juga
> butuh `donatur.view`, `payment-method.view`, dan `receiving-account.view`.

*Sidebar → Penghimpunan → CRM → Donasi Program → **Catat Transaksi***

| Isian | Wajib? | Penjelasan |
|---|---|---|
| Unit Pemilik | Ya | Default unit amanah aktif Anda. Wajib dipilih bila Anda tidak punya amanah aktif |
| Donatur | Ya | Ketik nama/HP lalu pilih. Belum terdaftar? Klik **Tambah Donatur cepat** |
| Kampanye | Tidak | Kampanye aktif dari Program unit ini dan unit di atasnya. Kosong = Dana Tidak Terikat |
| Jenis Dana | Ya | Lihat aturan di bawah |
| Nominal (Rp) | Ya | Lebih dari 0 |
| Tanggal Terima | Ya | Boleh mundur, tidak boleh di masa depan |
| Metode Pembayaran | Ya | Tunai, e-wallet/QRIS, atau transfer bank |
| Rekening Penerimaan | Bila non-tunai | Rekening aktif dengan metode yang sama, milik unit ini atau unit di atasnya |
| Hamba Allah | Tidak | Sembunyikan nama Donatur dari pihak luar (di portal admin nama tetap terlihat) |
| Catatan | Tidak | Keterangan tambahan |
| Bukti Transfer | Tidak | Gambar atau PDF. Diunggah setelah tersimpan dan **tidak bisa diganti** |

**Aturan Jenis Dana:**

- Kampanye dari Program yang punya kategori: Jenis Dana **terkunci** mengikuti kategori Program.
- Kampanye dari Program tanpa kategori: pilih **Zakat** atau **Infaq Terikat**.
- Tanpa Kampanye: pilih **Zakat** atau **Infaq Tidak Terikat**.

Klik **Simpan**, atau **Simpan & catat lagi untuk Donatur ini** untuk langsung mencatat transaksi
berikutnya dengan Donatur yang sama. Nomor transaksi dibuat otomatis, contoh `TRX-202612-000001`
(urut per bulan). Kategori Program ikut ditambahkan ke data Donatur.

### Tambah Donatur cepat

Tombol ini membuka form singkat: **Nama**, **No. HP**, **Jenis Donatur**, **Kategori**, dan **Gerai**
(otomatis bila unit Anda adalah Gerai). Donatur langsung terpilih setelah disimpan. Alamat dan data
lain dilengkapi nanti di menu Donatur. Butuh izin `donatur.create`.

## 2. Melihat Daftar dan Ringkasan Transaksi

*Sidebar → Penghimpunan → CRM → Donasi Program*

Gunakan filter **Tanggal terima**, **Unit** (termasuk unit di bawahnya), **Jenis Dana**, **Kampanye**,
**Metode Pembayaran**, **Rekening Penerimaan**, **Pencatat**, **Status**, dan **Verifikasi**.
Ringkasan di atas tabel mengikuti filter:

- **Berhasil**: termasuk transaksi yang sedang Pengajuan Batal.
- **Terverifikasi**: bagian dari Berhasil yang sudah dicek Keuangan.
- **Dibatalkan**: tidak dihitung di total Berhasil.

Klik **Detail** untuk melihat transaksi lengkap, bukti transfer (**Unduh**), status verifikasi, dan
**Riwayat Pengajuan Batal**.

### Kwitansi PDF

Di halaman **Detail**, klik **Unduh Kwitansi** untuk mengunduh kwitansi A5. Nomor kwitansi sama
dengan nomor transaksi. Kwitansi berisi unit pemilik, tanggal terima, nama Donatur, Jenis Dana,
Kampanye, Metode Pembayaran (dan rekening tujuan untuk non-tunai), nominal beserta terbilang, dan
nama pencatat sebagai penerima.

- Bisa dicetak oleh siapa pun yang boleh melihat transaksi itu, baik yang sudah maupun belum
  diverifikasi, termasuk yang sedang Pengajuan Batal.
- Transaksi **Dibatalkan** tidak bisa dicetak kwitansinya, dan tombolnya disembunyikan.
- Transaksi bertanda **Hamba Allah** selalu mencetak "Hamba Allah", tanpa nama Donatur.
- Kwitansi selalu berbahasa Indonesia, apa pun bahasa yang Anda pilih.
- Setiap unduhan kwitansi tercatat di Jejak Audit.

## 3. Pengajuan Batal

> **Izin:** pencatat transaksi atau pemegang `donation-transaction.cancel-request` (mengajukan),
> `donation-transaction.cancel-decide` (memutuskan).

**Mengajukan:** buka **Detail** transaksi → **Ajukan Batal** → isi **Alasan pembatalan** →
**Kirim Pengajuan**. Status menjadi **Pengajuan Batal** dan pemutus mendapat notifikasi.

**Memutuskan:** *Sidebar → Penghimpunan → Pengajuan Batal* (atau dari Detail transaksi):

- **Setujui**: status menjadi **Dibatalkan**. Catatan keputusan opsional.
- **Tolak**: status kembali **Berhasil**. Catatan keputusan wajib.

Pengaju mendapat notifikasi hasilnya. Anda **tidak bisa memutuskan pengajuan Anda sendiri**.
Transaksi tidak pernah dihapus.

## 4. Verifikasi Keuangan

> **Izin:** `donation-transaction.verify`.

*Sidebar → Penghimpunan → Keuangan → Verifikasi Keuangan*

1. Daftar berisi transaksi **Belum Diverifikasi** dalam cakupan Anda.
2. Centang transaksi (atau **Pilih semua di halaman ini**), lalu klik **Verifikasi terpilih**.
3. Klik sekali lagi untuk konfirmasi.

Transaksi bisa juga diverifikasi satu per satu dari halaman **Detail**. Verifikasi **tidak bisa
dicabut**. Transaksi yang Anda catat sendiri tidak bisa Anda verifikasi, dan transaksi yang
Dibatalkan tidak bisa diverifikasi.

## 5. Pundi Sedekah dan Kotak Amal

> **Izin:** `zisco-container.view`, `zisco-container.create`, `zisco-container.update`,
> `zisco-container.manage`.

- **Pundi Sedekah**: celengan yang dititipkan di rumah Donatur.
- **Kotak Amal**: kotak di lokasi umum, dititipkan ke Donatur **bukan Individu** (masjid,
  instansi, warung). Di layar, Donatur Kotak Amal disebut **Lokasi**.

*Sidebar → Penghimpunan → Zisco → Pundi Sedekah* (atau **Kotak Amal**) → **Tambah**

| Isian | Wajib? | Penjelasan |
|---|---|---|
| Unit Pemilik | Tidak | Kosongkan untuk memakai unit amanah aktif Anda |
| Donatur / Lokasi | Ya | Donatur dalam cakupan Anda. Bisa juga lewat **Tambah Donatur cepat** |
| Periode Penjemputan (hari) | Ya | Jarak antar penjemputan, default 30 |
| Petugas Langganan | Tidak | Amil yang biasa menjemput. Otomatis jadi petugas jadwal |
| Tanggal Ditempatkan | Ya | Tidak boleh di masa depan |
| Catatan Lokasi | Tidak | Mis. "di meja kasir" |

Kode dibuat otomatis (`PS-000001` untuk Pundi, `KA-000001` untuk Kotak Amal), dan jadwal penjemputan
pertama langsung dibuat. Yang bisa diubah kemudian hanya periode, Petugas Langganan, dan catatan
lokasi.

**Ubah Status:** di halaman ubah, pilih **Ditarik** atau **Hilang/Rusak** dan isi catatan. Status ini
**tidak bisa dikembalikan ke Aktif**, dan jadwal yang masih terbuka otomatis ditunda.

**Detail/History:** klik **Detail** di daftar untuk melihat **Total Terhimpun**, **Riwayat Jadwal
Penjemputan**, dan **Transaksi Zisco**.

## 6. Jadwal Penjemputan

> **Izin:** `pickup-schedule.view` (melihat), `pickup-schedule.assign` (bagi tugas, ubah, jadwal
> manual), `pickup-schedule.record` (petugas mencatat hasil), `pickup-schedule.record-on-behalf`
> (admin mencatat atas nama petugas).

*Sidebar → Penghimpunan → Zisco → Jadwal Penjemputan*

Setiap Pundi/Kotak aktif punya **satu jadwal terbuka**. Jadwal yang lewat tanggal ditandai
**Terlambat**.

- **Bagi Tugas:** centang jadwal yang belum punya petugas → pilih **Petugas Penjemputan** →
  **Tetapkan Petugas**. Petugas mendapat notifikasi.
- **Ubah:** **Ganti Petugas** atau **Ubah Tanggal** untuk satu jadwal.
- **Jadwal Manual:** untuk Pundi/Kotak aktif yang belum punya jadwal terbuka.
- **Ringkasan pagi:** setiap pagi (default 06:00 WITA) petugas mendapat notifikasi jumlah jadwal
  hari ini dan yang terlambat.

### Mencatat hasil penjemputan

Klik **Catat Hasil** pada jadwal terbuka, lalu pilih **Hasil**:

- **Selesai**: isi **Nominal (Rp)** dan **Tanggal penjemputan**. Sistem membuat **Transaksi Zisco**
  (Tunai, Infaq Tidak Terikat) dan jadwal berikutnya sesuai periode. Isi **0** bila Pundi/Kotak
  kosong: jadwal tetap Selesai tanpa transaksi.
- **Ditunda**: isi **Alasan ditunda** dan **Tanggal jadwal baru**. Jadwal baru dibuat dengan petugas
  yang sama.

### Catat koreksi

Bila nominal hasil penjemputan salah: ajukan pembatalan transaksi yang salah (bagian 3). Setelah
disetujui, buka **Detail** Pundi/Kotak → di riwayat jadwal klik **Catat koreksi** → isi **Nominal yang
benar** dan **Alasan koreksi**. Koreksi dicatat sebagai transaksi pengganti pada jadwal yang sama.

## 7. Riwayat Donasi di Detail Donatur

Di *Sidebar → Data → Donatur → Detail*, tab **Donasi** menampilkan semua Transaksi Program dan
Pundi Sedekah milik Donatur tersebut, lengkap dengan filter dan ringkasan (butuh
`donation-transaction.view`). Tab **Pundi & Kotak Amal** menampilkan Pundi/Kotak yang dititipkan
(butuh `zisco-container.view`). Transaksi Kotak Amal tidak dihitung sebagai donasi pribadi pemilik
lokasi; lihat History Kotak Amal-nya.

## 8. Export Excel

Tombol **Export Excel** ada di **Donasi Program**, **Pundi Sedekah**, **Kotak Amal**, **Jadwal
Penjemputan**, riwayat transaksi di Detail Pundi/Kotak, dan tab **Donasi** di Detail Donatur.

1. Atur filter, lalu klik **Cari** supaya tabel menampilkan data yang Anda inginkan.
2. Klik **Export Excel**. File `.xlsx` berisi semua baris yang cocok dengan filter, bukan hanya
   halaman tabel yang sedang tampil.

- Butuh hak `donation-transaction.export` (diberikan ke Admin dan Keuangan) dan hak melihat daftar
  itu. Tanpa hak ini tombolnya tidak tampil.
- Isi file mengikuti unit yang boleh Anda lihat, sama seperti tabel.
- Kolom nominal berupa angka, jadi bisa langsung dijumlahkan di Excel.
- Export dibatasi beberapa kali per menit untuk setiap user.
- Setiap export tercatat di Jejak Audit beserta jumlah baris dan nama filter yang dipakai.

## Jika Muncul Pesan Error

| Pesan | Penyebab dan solusi |
|---|---|
| Pilih unit pemilik transaksi... | Anda tidak punya amanah aktif. Pilih **Unit Pemilik** |
| Kampanye tidak aktif atau bukan milik Program unit ini... | Pilih Kampanye dari Program unit Anda atau unit di atasnya |
| Jenis Dana tidak sesuai... | Ikuti aturan Jenis Dana di bagian 1 |
| Pilih rekening penerimaan aktif... | Metode non-tunai wajib rekening yang sah untuk unit ini |
| Bukti transfer sudah dilampirkan... | Bukti hanya bisa diunggah sekali |
| Kotak Amal hanya dapat dititipkan ke Donatur yang jenisnya bukan Individu | Pilih Donatur berjenis Institusi/Masjid/Toko |
| Transaksi yang Anda catat sendiri tidak bisa Anda verifikasi | Minta pemegang hak lain memverifikasi |
| Transaksi yang sudah dibatalkan tidak bisa dicetak kwitansinya | Kwitansi hanya untuk transaksi yang tidak Dibatalkan. Catat ulang transaksi yang benar bila perlu |
| Terlalu banyak permintaan export. Coba lagi dalam satu menit. | Tunggu satu menit, lalu klik **Export Excel** lagi |
