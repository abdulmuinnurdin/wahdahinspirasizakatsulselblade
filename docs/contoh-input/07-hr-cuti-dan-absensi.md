# 07 — Contoh Input: HR (Jenis Cuti, Pengajuan Cuti, Absensi)

**Prasyarat:** [01](01-data-master.md), [02](02-access.md), dan [03-data-amil.md](03-data-amil.md)
bagian 1–3 selesai. Ahmad Demo dan Siti Demo sudah punya membership dan amanah aktif.
**Login sebagai:** `admin.hr@example.com` / `Demo12345!` (Admin HR, scope Wilayah Demo Sulsel).
**Menu:** *Sidebar → HR*

> **Catatan versi saat ini:** form HR masih meminta **ID angka** (Amil ID, Jenis Cuti ID,
> Assignment ID). Siapkan ID-nya dulu:
>
> | ID | Cara melihat |
> |---|---|
> | Amil ID Ahmad Demo / Siti Demo | Kolom **ID** di tabel *Data → Amil* |
> | Jenis Cuti ID | Kolom **ID** di *HR → Jenis Cuti* setelah langkah 1 |
> | Assignment ID | Belum tampil di UI. Ambil lewat API `GET /api/v1/amils/{id amil}/assignments` (lihat file 03 bagian 3) |
>
> Pada contoh di bawah, ID ditulis sebagai `{id Ahmad Demo}` dan seterusnya. Ganti dengan angka dari aplikasi.

## 1. Jenis Cuti — *HR → Jenis Cuti*

| Kode | Nama | Aktif |
|---|---|---|
| CUTI-TAHUNAN | Cuti Tahunan | ✔ |
| CUTI-SAKIT | Cuti Sakit | ✔ |
| CUTI-LAMA | Cuti Lama (contoh nonaktif) | ✔ → lalu klik **Nonaktifkan** |

**Uji negatif:** Kode `CUTI-TAHUNAN` dipakai lagi → *Kode sudah digunakan*.

## 2. Pengajuan Cuti — *HR → Pengajuan Cuti*

| No | Amil ID | Jenis Cuti ID | Mulai | Selesai | Alasan | Keputusan |
|---|---|---|---|---|---|---|
| 1 | `{id Ahmad Demo}` | `{id Cuti Tahunan}` | 2027-01-20 | 2027-01-22 | Acara keluarga (contoh) | **Setujui** |
| 2 | `{id Siti Demo}` | `{id Cuti Sakit}` | 2027-01-05 | 2027-01-06 | Demam (contoh) | **Tolak**, alasan: `Lampirkan surat dokter (contoh)` |
| 3 | `{id Ahmad Demo}` | `{id Cuti Tahunan}` | 2027-03-01 | 2027-03-01 | Urusan pribadi (contoh) | Biarkan **Menunggu** |

**Hasil yang diharapkan:**

| Pengajuan | Status akhir |
|---|---|
| 1 | **Disetujui** |
| 2 | **Ditolak**, kolom **Alasan Tolak** berisi alasan di atas |
| 3 | **Menunggu** |

**Uji negatif:**

| Aksi | Pesan yang diharapkan |
|---|---|
| Selesai `2027-01-19` untuk Mulai `2027-01-20` | Ditolak: tanggal selesai lebih awal dari tanggal mulai |
| Jenis Cuti ID = `{id Cuti Lama}` (nonaktif) | Ditolak: jenis cuti tidak valid |
| Klik **Setujui** lagi pada pengajuan 1 (mis. di dua tab browser) | Leave request ini sudah diproses sebelumnya (BR-LEAVE-05). |

## 3. Absensi — *HR → Absensi*

### 3.1 Check-in / Check-out

| Langkah | Assignment ID | Tombol | Hasil |
|---|---|---|---|
| 1 | `{assignment Ahmad Demo di Gerai Demo Panakkukang}` | **Check-in** | Jam Masuk tercatat, status **Hadir** |
| 2 | (sama) | **Check-out** | Jam Pulang tercatat |

### 3.2 Izin, Sakit, Alpha

| Assignment ID | Status | Tanggal | Keterangan |
|---|---|---|---|
| `{assignment Siti Demo}` | Izin | (kemarin) | Mengurus dokumen keluarga (contoh) |
| `{assignment Siti Demo}` | Sakit | (2 hari lalu) | Demam (contoh) |
| `{assignment Ahmad Demo}` | Alpha | (3 hari lalu) | Tanpa keterangan (contoh) |

**Hasil:** tabel absensi menampilkan status Hadir, Izin, Sakit, dan Alpha sesuai input.

**Uji negatif (setelah [03-data-amil.md](03-data-amil.md) bagian 7 dijalankan):**

| Aksi | Pesan yang diharapkan |
|---|---|
| Check-in dengan assignment yang sudah diakhiri | Assignment ini sudah berakhir, tidak dapat dipakai untuk absensi (AC-ATT-02). |

## 4. Lewat API (opsional)

Untuk aplikasi mobile, Amil mengajukan cuti sendiri:

`POST /api/v1/amils/{id Ahmad Demo}/leave-requests`

```json
{
  "data": {
    "type": "leave-requests",
    "attributes": {
      "leave_type_id": 1,
      "start_date": "2027-04-01",
      "end_date": "2027-04-02",
      "reason": "Contoh pengajuan dari API"
    }
  }
}
```

**Selesai.** Jika sudah selesai semua, jalankan [03-data-amil.md](03-data-amil.md) bagian 7
lalu [08-login-profil-dan-audit.md](08-login-profil-dan-audit.md).
