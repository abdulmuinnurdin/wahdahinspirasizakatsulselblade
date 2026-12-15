# HR: Cuti dan Absensi

Menu **HR** dipakai untuk mengelola pengajuan cuti dan catatan kehadiran harian Amil.

> **Siapa yang bisa memakai:** pengguna dengan permission `leave-type.*` (jenis cuti),
> `leave.*` (pengajuan dan approval cuti), dan `attendance.*` (absensi).

> **Catatan versi saat ini:** beberapa form HR masih meminta **ID** (angka) Amil, jenis cuti,
> atau assignment, belum berupa pilihan nama. ID bisa dilihat di kolom **ID** pada tabel menu
> terkait (misalnya ID jenis cuti di tabel **Jenis Cuti**). Panduan ini akan diperbarui saat
> form tersebut diganti menjadi daftar pilihan.

## 1. Jenis Cuti

**Cara membuka:** *Sidebar → HR → Jenis Cuti*

Data acuan jenis cuti, misalnya Cuti Tahunan atau Cuti Sakit. Halaman ini memakai pola form +
tabel biasa.

1. Isi **Kode** dan **Nama** jenis cuti, lalu centang **Aktif**.
2. Klik **Simpan**.
3. Gunakan **Edit** untuk mengubah dan **Aktifkan/Nonaktifkan** untuk mengatur status.

## 2. Pengajuan Cuti

**Cara membuka:** *Sidebar → HR → Pengajuan Cuti*

### Mengajukan cuti

1. Di form **Tambah Pengajuan Cuti**, isi:

   | Isian | Wajib? | Penjelasan |
   |---|---|---|
   | Amil ID | Ya | ID Amil yang mengajukan cuti |
   | Jenis Cuti ID | Ya | ID jenis cuti (lihat tabel **Jenis Cuti**) |
   | Mulai | Ya | Tanggal mulai cuti |
   | Selesai | Ya | Tanggal selesai cuti |
   | Alasan | Ya | Alasan mengajukan cuti |

2. Klik **Simpan**. Status pengajuan menjadi **Menunggu**.

### Menyetujui atau menolak cuti (atasan)

1. Di tabel **Daftar Pengajuan Cuti**, cari pengajuan berstatus **Menunggu**.
2. Klik **Setujui** untuk menyetujui.
3. Atau klik **Tolak**, lalu isi alasan menolak pengajuan.

| Status | Arti |
|---|---|
| **Menunggu** | Belum diputuskan |
| **Disetujui** | Cuti disetujui |
| **Ditolak** | Cuti ditolak. Alasannya tampil di kolom **Alasan Tolak** |

## 3. Absensi

**Cara membuka:** *Sidebar → HR → Absensi*

Absensi dicatat per **assignment** (amanah aktif Amil di sebuah unit). Lihat tab **Amanah Di
WIZ** di bab **Data Amil**.

### Check-in dan check-out

1. Di bagian **Check-in / Check-out**, isi **Assignment ID** dengan ID assignment aktif.
   ID assignment **belum tampil** di tab **Amanah Di WIZ**. Mintalah ID-nya kepada
   administrator sistem.
2. Klik **Check-in** saat mulai bekerja. Jam masuk tercatat otomatis.
3. Klik **Check-out** saat pulang. Jam pulang tercatat otomatis.

### Mencatat izin, sakit, atau alpha

1. Isi **Assignment ID**.
2. Pilih **Status**: **Izin**, **Sakit**, atau **Alpha**.
3. Isi **Tanggal** dan **Keterangan**.
4. Klik **Simpan**.

### Membaca tabel absensi

Kolom **Tanggal**, **Jam Masuk**, **Jam Pulang**, dan **Status** (Hadir, Izin, Sakit, Alpha)
menunjukkan riwayat kehadiran.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| ... tidak valid / tidak ditemukan | ID Amil, jenis cuti, atau assignment salah | Cek kembali ID di tabel menu terkait |
| end_date tidak boleh lebih awal dari start_date | Tanggal **Selesai** lebih awal dari **Mulai** | Perbaiki urutan tanggal cuti |
| Leave request ini sudah diproses sebelumnya | Pengajuan sudah disetujui/ditolak oleh pengguna lain | Muat ulang halaman untuk melihat status terbaru |
| Assignment ini sudah berakhir, tidak dapat dipakai untuk absensi | Amanah Amil sudah diakhiri | Gunakan ID assignment yang masih aktif |
