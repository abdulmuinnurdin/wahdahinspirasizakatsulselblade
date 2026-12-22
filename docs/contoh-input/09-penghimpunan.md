# 09 — Contoh Input: Penghimpunan

**Prasyarat:** [01-data-master.md](01-data-master.md) (termasuk §5.4 Metode Pembayaran dan §5.5
Rekening Penerimaan), [02-access.md](02-access.md), [03-data-amil.md](03-data-amil.md),
[04-data-donatur.md](04-data-donatur.md), dan [06-program-dan-spp.md](06-program-dan-spp.md) selesai.
**Menu:** *Sidebar → Penghimpunan*

Alur yang diuji: catat Transaksi Program → bukti transfer → Pengajuan Batal → Verifikasi Keuangan →
Pundi Sedekah & Kotak Amal → bagi tugas jadwal → catat hasil penjemputan → koreksi → riwayat di
Detail Donatur.

> **Izin yang dipakai:** tambahkan ke role user demo (atau pakai `super-admin`):
> `donation-transaction.view|create|verify|cancel-request|cancel-decide`,
> `zisco-container.view|create|update|manage`, `pickup-schedule.view|assign|record|record-on-behalf`,
> plus `donatur.view|create`, `payment-method.view`, `receiving-account.view`.

## 1. Transaksi Program — login `admin.gerai@example.com` / `Demo12345!`

*Penghimpunan → CRM → Donasi Program → **Catat Transaksi***

| Isian | Transaksi A | Transaksi B | Transaksi C |
|---|---|---|---|
| Unit Pemilik | (default unit amanah) | (default) | (default) |
| Donatur | Budi Demo | Budi Demo | PT Contoh Demo Abadi |
| Kampanye | — (kosong) | Kegiatan Demo Gerobak Usaha | Kegiatan Demo Beasiswa Semester 1 |
| Jenis Dana | Zakat | (terkunci / Infaq Terikat) | (terkunci / Infaq Terikat) |
| Nominal (Rp) | 2500000 | 150000 | 5000000 |
| Tanggal Terima | hari ini | kemarin | hari ini |
| Metode Pembayaran | Tunai | QRIS | BSI |
| Rekening Penerimaan | — | ID1020304050 | 7123456789 |
| Hamba Allah | — | ✔ | — |

Simpan A dengan **Simpan & catat lagi untuk Donatur ini**, lalu isi B tanpa memilih Donatur lagi.

**Hasil yang diharapkan:**
- Nomor transaksi `TRX-YYYYMM-000001`, `...000002`, `...000003` berurutan.
- Tanggal Terima besok ditolak ("tidak boleh di masa depan").
- Metode BSI tanpa rekening ditolak; Tunai dengan rekening ditolak.
- Setelah C tersimpan, unggah bukti transfer (PDF/JPG) di Detail. Unggah kedua kali ditolak.
- Di Detail Donatur Budi Demo, kategori Program dari Kampanye B ikut ditambahkan.

**Tambah Donatur cepat:** di form Catat Transaksi klik **Tambah Donatur cepat** → Nama `Warung Demo
Berkah`, No. HP `081200000301`, Jenis `Toko/Warung`, Kategori `Infaq Tidak Terikat`. Donatur langsung
terpilih.

## 2. Daftar dan Ringkasan

*Penghimpunan → CRM → Donasi Program*, filter **Tanggal terima** bulan ini.

**Hasil:** ringkasan **Berhasil** = Rp7.650.000 (3 transaksi), **Terverifikasi** = Rp0,
**Dibatalkan** = Rp0. Filter **Kampanye: Dana Tidak Terikat** menampilkan hanya Transaksi A.

## 3. Pengajuan Batal

1. Masih sebagai `admin.gerai@example.com`: buka Detail Transaksi B → **Ajukan Batal** → alasan
   `Salah pilih Kampanye` → **Kirim Pengajuan**. Status jadi **Pengajuan Batal**; ringkasan
   Berhasil tetap Rp7.650.000.
2. Login `keuangan@example.com`: lonceng notifikasi menampilkan pengajuan → *Penghimpunan →
   Pengajuan Batal* → **Setujui**.
3. **Hasil:** Transaksi B **Dibatalkan**, ringkasan Berhasil Rp7.500.000, Dibatalkan Rp150.000.
   `admin.gerai` mendapat notifikasi hasilnya.
4. Uji tolak: ajukan batal Transaksi C → `keuangan` klik **Tolak** tanpa catatan (ditolak, catatan
   wajib) → isi `Nominal sudah benar` → status kembali **Berhasil**.

## 4. Verifikasi Keuangan — login `keuangan@example.com`

*Penghimpunan → Keuangan → Verifikasi Keuangan* → centang Transaksi A dan C → **Verifikasi
terpilih** → klik lagi.

**Hasil:** keduanya **Terverifikasi** (tidak bisa dicabut). Transaksi B tidak muncul di daftar.
Login `admin.gerai` dan buka Detail A: tidak ada tombol Verifikasi untuk transaksi yang dicatat
sendiri.

## 5. Pundi Sedekah dan Kotak Amal — login `admin.gerai@example.com`

| Isian | Pundi | Kotak Amal |
|---|---|---|
| Menu | Zisco → Pundi Sedekah → Tambah | Zisco → Kotak Amal → Tambah |
| Donatur / Lokasi | Budi Demo | Warung Demo Berkah |
| Periode Penjemputan (hari) | 30 | 14 |
| Petugas Langganan | (Amil demo dari file 03) | — |
| Tanggal Ditempatkan | 2026-12-01 | hari ini |
| Catatan Lokasi | Di ruang tamu | Di meja kasir |

**Hasil yang diharapkan:**
- Kode `PS-000001` dan `KA-000001`.
- Kotak Amal dengan Donatur **Budi Demo** (Individu) ditolak.
- Pundi langsung punya jadwal 2026-12-31 dengan petugas = Petugas Langganan; Kotak Amal punya jadwal
  hari ini + 14 tanpa petugas.

## 6. Jadwal Penjemputan

*Penghimpunan → Zisco → Jadwal Penjemputan*

1. **Bagi Tugas:** centang jadwal Kotak Amal → pilih Amil demo → **Tetapkan Petugas**. Amil
   mendapat notifikasi penugasan.
2. **Catat Hasil** jadwal Pundi → **Selesai**, Nominal `87500`, tanggal hari ini.
   **Hasil:** Transaksi Zisco baru (Tunai, Infaq Tidak Terikat) dan jadwal berikutnya hari ini + 30.
3. **Catat Hasil** jadwal Kotak Amal → **Ditunda**, alasan `Warung tutup`, tanggal baru besok.
   **Hasil:** jadwal lama **Ditunda**, jadwal baru besok dengan petugas yang sama.
4. Ringkasan pagi (opsional): `php artisan penghimpunan:pickup-morning-digest` lalu
   `php artisan queue:work`. Petugas dengan jadwal hari ini/terlambat mendapat notifikasi.

## 7. Catat Koreksi

1. Ternyata hasil Pundi seharusnya Rp78.500: ajukan batal Transaksi Zisco Rp87.500 dan setujui
   sebagai `keuangan` (bagian 3).
2. Buka *Zisco → Pundi Sedekah → Detail PS-000001* → di riwayat jadwal klik **Catat koreksi** →
   Nominal `78500`, alasan `Salah hitung`.
3. **Hasil:** Total Terhimpun Rp78.500; tidak ada jadwal baru yang dibuat.

## 8. Riwayat di Detail Donatur

*Data → Donatur → Budi Demo → tab **Donasi***

**Hasil:** Transaksi A, B (Dibatalkan), dan Transaksi Zisco Pundi tampil; ringkasan memisahkan
Berhasil dan Dibatalkan. Tab **Pundi & Kotak Amal** menampilkan `PS-000001`. Di Detail Warung Demo
Berkah, transaksi Kotak Amal **tidak** muncul di tab Donasi.
