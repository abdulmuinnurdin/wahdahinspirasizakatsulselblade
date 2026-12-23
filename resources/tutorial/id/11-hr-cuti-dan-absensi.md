# SDM: Cuti dan Absensi

Menu **SDM** dipakai untuk mengelola pengajuan cuti dan catatan kehadiran harian Amil.

> **Siapa yang bisa memakai:** pengguna dengan izin akses `leave-type.*` (jenis cuti),
> `leave.*` (pengajuan dan persetujuan cuti), dan `attendance.*` (absensi).

> **Catatan versi saat ini:** beberapa form SDM masih meminta **ID** (angka) Amil, jenis cuti,
> atau amanah, belum berupa pilihan nama. ID bisa dilihat di kolom **ID** pada tabel menu
> terkait (misalnya ID jenis cuti di tabel **Jenis Cuti**). Panduan ini akan diperbarui saat
> form tersebut diganti menjadi daftar pilihan.

## 1. Jenis Cuti

**Cara membuka:** *Sidebar → SDM → Jenis Cuti*

Data acuan jenis cuti, misalnya Cuti Tahunan atau Cuti Sakit. Halaman ini memakai pola form +
tabel biasa.

1. Isi **Kode** dan **Nama** jenis cuti, lalu centang **Aktif**.
2. Klik **Simpan**.
3. Gunakan **Ubah** untuk mengubah dan **Aktifkan/Nonaktifkan** untuk mengatur status.

## 2. Pengajuan Cuti

**Cara membuka:** *Sidebar → SDM → Pengajuan Cuti*

### Mengajukan cuti

1. Di form **Tambah Pengajuan Cuti**, isi:

   | Isian | Wajib? | Penjelasan |
   |---|---|---|
   | ID Amil | Ya | ID Amil yang mengajukan cuti |
   | ID Jenis Cuti | Ya | ID jenis cuti (lihat tabel **Jenis Cuti**) |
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

**Cara membuka:** *Sidebar → SDM → Absensi*

Absensi dicatat per **amanah** (amanah aktif Amil di sebuah unit). Lihat tab **Amanah Di
WIZ** di bab **Data Amil**.

### Absen Masuk dan Absen Pulang

1. Di bagian **Absen Masuk / Absen Pulang**, isi **ID Amanah** dengan ID amanah aktif.
   ID amanah **belum tampil** di tab **Amanah Di WIZ**. Mintalah ID-nya kepada
   administrator sistem.
2. Klik **Absen Masuk** saat mulai bekerja. Jam masuk tercatat otomatis.
3. Klik **Absen Pulang** saat pulang. Jam pulang tercatat otomatis.

### Mencatat izin, sakit, atau alpha

1. Isi **ID Amanah**.
2. Pilih **Status**: **Izin**, **Sakit**, atau **Alpa**.
3. Isi **Tanggal** dan **Keterangan**.
4. Klik **Simpan**.

### Membaca tabel absensi

Kolom **Tanggal**, **Jam Masuk**, **Jam Pulang**, dan **Status** (Hadir, Izin, Sakit, Alpha)
menunjukkan riwayat kehadiran.

## Jika Muncul Pesan Error

| Pesan | Penyebab | Yang harus dilakukan |
|---|---|---|
| ... tidak valid / tidak ditemukan | ID Amil, jenis cuti, atau amanah salah | Cek kembali ID di tabel menu terkait |
| Tanggal selesai tidak boleh lebih awal dari tanggal mulai | Tanggal **Selesai** lebih awal dari **Mulai** | Perbaiki urutan tanggal cuti |
| Pengajuan cuti ini sudah diproses sebelumnya | Pengajuan sudah disetujui/ditolak oleh pengguna lain | Muat ulang halaman untuk melihat status terbaru |
| Amanah ini sudah berakhir, tidak dapat dipakai untuk absensi | Amanah Amil sudah diakhiri | Gunakan ID amanah yang masih aktif |
