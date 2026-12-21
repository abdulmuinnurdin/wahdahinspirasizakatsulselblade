# 06 — Contoh Input: Program dan SPP (Approval Berjenjang)

**Prasyarat:** [01-data-master.md](01-data-master.md) (termasuk bagian 7, data acuan Program)
dan [02-access.md](02-access.md) selesai.
**Menu:** *Sidebar → Program*

Alur yang diuji:

```mermaid
flowchart LR
    G[Goals Tahunan] --> P[Program] --> C[Campaign] --> S[SPP diajukan]
    S --> T1[Tahap 1: Gerai Demo Panakkukang]
    T1 --> T2[Tahap 2: Kota Demo Makassar]
    T2 --> T3[Tahap 3: Wilayah Demo Sulsel, 2 approver]
    T3 --> T4[Tahap 4-5: Nasional dan Pusat, tanpa approver = dilewati]
    T4 --> A[Disetujui] --> D[Dicairkan]
```

## 1. Goals Tahunan

**Login sebagai:** `test@example.com` / `password`. **Menu:** *Program → Goals Tahunan*.

1. Pilih **Tahun** `2027` di bagian atas.
2. Isi form **Tambah Goals Tahunan**:

| Isian | Nilai |
|---|---|
| Tahun | 2027 |
| Nama | Goals Demo 2027: Penyaluran Zakat Sulsel |
| Target Dana | 5000000000 |
| Deskripsi | Target contoh untuk uji alur |
| Status | Aktif |

**Uji negatif:** tambah Goals kedua dengan Tahun `2027` → ditolak (satu Goals per tahun).

## 2. Program

**Login sebagai:** `staf.program@example.com` / `Demo12345!`. **Menu:** *Program → Daftar Program*.

| Isian | Program 1 | Program 2 |
|---|---|---|
| Goals Tahunan | Goals Demo 2027: Penyaluran Zakat Sulsel | Goals Demo 2027: Penyaluran Zakat Sulsel |
| Klaster Program | Ekonomi | Pendidikan |
| Bidang Program | Pemberdayaan | Bantuan Langsung |
| Kategori Donatur | Zakat | Infaq Terikat |
| Unit Organisasi | Gerai Demo Panakkukang | Gerai Demo Panakkukang |
| Nama | Program Demo Modal Usaha Mikro | Program Demo Beasiswa Anak |
| Target Dana | 150000000 | 75000000 |
| Deskripsi | Bantuan modal untuk mustahik produktif | Beasiswa untuk anak mustahik |
| Status | Aktif | Aktif |

**Hasil:** **Kode** otomatis `PRG-000001` dan `PRG-000002` (unik).

> Klaster dan Bidang **tidak saling menyaring**. Kombinasi apa pun boleh disimpan.

**Uji negatif:**

| Aksi | Hasil yang diharapkan |
|---|---|
| Simpan tanpa Goals Tahunan | Ditolak, Goals Tahunan wajib |
| Unit Organisasi *Gerai Demo Mamuju* | Unit tidak tersedia/ditolak (di luar scope Staf Program) |

## 3. Campaign

**Masih login sebagai** `staf.program@example.com`. **Menu:** *Program → Campaign*.

| Isian | Campaign 1 | Campaign 2 |
|---|---|---|
| Program | Program Demo Modal Usaha Mikro | Program Demo Beasiswa Anak |
| Nama | Kegiatan Demo Gerobak Usaha | Kegiatan Demo Beasiswa Semester 1 |
| Tanggal Mulai | 2027-01-10 | 2027-02-01 |
| Tanggal Selesai | 2027-03-31 | 2027-06-30 |
| Target Dana | 50000000 | 25000000 |
| Deskripsi | Pengadaan gerobak untuk 10 mustahik | Beasiswa 20 anak |
| Status | Berjalan | Direncanakan |

**Uji negatif:** Tanggal Selesai `2027-01-01` (sebelum Tanggal Mulai) → ditolak.

## 4. SPP A — Skenario Disetujui sampai Dicairkan

### 4.1 Mengajukan

**Login sebagai:** `staf.program@example.com`. **Menu:** *Program → SPP & Approval*.

| Isian | Nilai |
|---|---|
| Kegiatan | Kegiatan Demo Gerobak Usaha |
| Unit Pengaju | Gerai Demo Panakkukang (terisi otomatis, read-only) |
| Tanggal Kegiatan | 2027-01-15 |
| Kategori Asnaf | Miskin |
| Jumlah Mustahik | 10 |
| Jumlah Penerima Manfaat | 40 |
| Total Permintaan Dana | 25000000 |
| Sumber Dana | Dana Zakat |
| Jenis Penyaluran | Barang |
| Catatan | Pengadaan 10 gerobak usaha (contoh) |

**Hasil:** kode `SPP-000001`, status **Diajukan**. Di **Detail → Riwayat Approval**, tahap 1
berisi **Approver Gerai Demo** dengan keputusan *pending*. Staf Program **tidak** tercantum
sebagai approver, karena pengaju tidak menyetujui SPP-nya sendiri.

**Uji edit:** selama status masih **Diajukan**, ubah Total Permintaan Dana menjadi `24000000`
→ berhasil.

### 4.2 Tahap 1 — Gerai

**Login sebagai:** `approver.gerai@example.com`. Tab **Menunggu Saya** → **Detail** →
**Setujui**, Catatan Keputusan: `Sesuai kebutuhan gerai (contoh)`.

**Hasil:** pesan *"SPP berhasil disetujui."* Status **Dalam Review**. Tahap aktif pindah ke
**Kota Demo Makassar**.

### 4.3 Tahap 2 — Kota

**Login sebagai:** `approver.kota@example.com` → **Setujui**, catatan `OK (contoh)`.

**Hasil:** tahap aktif pindah ke **Wilayah Demo Sulsel** dengan **dua** approver *pending*.

### 4.4 Tahap 3 — Wilayah (uji unanimous)

1. **Login sebagai:** `approver.wilayah1@example.com` → **Setujui**.
   **Hasil:** SPP **tetap** di tahap Wilayah, karena masih menunggu approver kedua.
2. **Login sebagai:** `approver.wilayah2@example.com` → **Setujui**.
   **Hasil:** tahap Nasional dan Pusat **dilewati otomatis** (tidak punya approver), dan status
   menjadi **Disetujui**. Riwayat Approval / Audit Trail mencatat tahap yang dilewati.

### 4.5 Pencairan

**Login sebagai:** `keuangan@example.com`. Tab **Disetujui** → **Tandai Dicairkan**,
Tanggal Pencairan = hari ini.

**Hasil:** status **Dicairkan**.

**Uji negatif:**

| Aksi | Hasil yang diharapkan |
|---|---|
| Tanggal Pencairan besok | Ditolak: tidak boleh setelah hari ini |
| Login `staf.program@example.com`, ubah Total Permintaan Dana SPP-000001 | Ditolak/tombol Edit tidak tersedia (bukan status Diajukan) |

## 5. SPP B — Skenario Ditolak

**Login sebagai:** `staf.program@example.com`, ajukan:

| Isian | Nilai |
|---|---|
| Kegiatan | Kegiatan Demo Beasiswa Semester 1 |
| Tanggal Kegiatan | 2027-02-05 |
| Kategori Asnaf | Fakir |
| Jumlah Mustahik | 20 |
| Jumlah Penerima Manfaat | 20 |
| Total Permintaan Dana | 30000000 |
| Sumber Dana | Dana Infak |
| Jenis Penyaluran | Tunai |
| Catatan | (kosong) |

1. `approver.gerai@example.com` → **Setujui**.
2. `approver.kota@example.com` → **Tolak** dengan Catatan Keputusan **kosong**.
   **Hasil:** ditolak dengan pesan *Alasan penolakan wajib diisi*.
3. Ulangi **Tolak**, Catatan Keputusan: `Melebihi target campaign (contoh)`.
   **Hasil:** *"SPP berhasil ditolak."* Status **Ditolak** (final). Tahap Wilayah **tidak**
   pernah aktif.

## 6. Uji Hak Akses SPP

| Login sebagai | Aksi | Hasil yang diharapkan |
|---|---|---|
| `approver.kota@example.com` | Buka SPP baru yang masih di tahap Gerai | Tombol **Setujui/Tolak** tidak muncul |
| `test@example.com` (scope All Organization, tanpa unit) | Tambah SPP | *Anda belum terdaftar di unit organisasi mana pun...* |
| `operator.sulbar@example.com` | Buka SPP & Approval | SPP Sulsel tidak terlihat |

## 6b. Dasbor Program

**Login sebagai:** `staf.program@example.com`, setelah SPP A dicairkan dan SPP B ditolak.
**Menu:** *Program → Dasbor Program*, **Tahun** `2027`.

| Yang dicek | Hasil yang diharapkan |
|---|---|
| Total Dana Diajukan | Jumlah SPP A + SPP B (SPP ditolak tetap dihitung) |
| Total Dana Disetujui dan Total Dana Tersalurkan | Hanya SPP A |
| % Capaian Target Tahunan | Nominal SPP A ÷ 5.000.000.000 × 100 |
| Total Donasi Diterima dan % Penyaluran | `Rp. 0,-` dan `–` (modul Transaksi Donasi belum ada) |
| Klik **+** pada Program Demo Modal Usaha Mikro | Muncul rincian per kampanye |

## 7. Uji Pengganti Approver (opsional, untuk developer/QA)

1. Ajukan SPP C (isi bebas seperti SPP A).
2. Sebelum `approver.gerai@example.com` memutuskan, cabut role **Approver SPP** darinya di
   *Access → Hak Akses Pengguna*, lalu beri role itu ke `admin.gerai@example.com`.
3. Jalankan `php artisan program:sync-disbursement-approvals`, atau tunggu scheduler 15 menit.

**Hasil:** baris approval Approver Gerai Demo menjadi *superseded*, dan muncul baris *pending*
baru untuk Admin Gerai Demo. Kembalikan role seperti semula setelah selesai.

**Selesai.**
