# 02 — Contoh Input: Access (Role, User, Hak Akses)

**Prasyarat:** [01-data-master.md](01-data-master.md) selesai.
**Login sebagai:** `test@example.com` / `password` (super-admin).
**Menu:** *Sidebar → Access*

Setiap user butuh **dua hal** supaya bisa bekerja:
1. **Role**: menentukan aksi apa yang boleh dilakukan (permission).
2. **Scope akses**: menentukan wilayah/unit mana yang datanya terlihat.

User yang punya role tetapi belum punya scope akan melihat menu, tetapi tabelnya kosong.

## 1. Role — *Access → Role*

Buat role, lalu klik **Edit Permission** dan centang permission berikut:

| Nama Role | Permission yang dicentang |
|---|---|
| **Admin Gerai** | `donatur.*` (view, create, update, manage), `mustahik.*`, `amil.view`, `donatur-type.view`, `donatur-category.view`, `occupation.view`, `business-field.view`, `education-level.view`, `country.view`, `province.view`, `city.view`, `outlet.view`, `organization.view` |
| **Staf Program** | `annual-goal.view`, `program.view`, `program.create`, `program.update`, `program-campaign.view`, `program-campaign.create`, `program-campaign.update`, `program-disbursement.view`, `program-disbursement.create`, `program-disbursement.update`, `program-cluster.view`, `program-field.view`, `donatur-category.view`, `asnaf-category.view`, `fund-source.view`, `distribution-type.view`, `organization.view` |
| **Approver SPP** | `program-disbursement.view`, `program-disbursement.approve`, `program.view`, `program-campaign.view` |
| **keuangan** (sudah ada dari seeder, cukup **Edit Permission**) | Bawaan: `donation-transaction.view`, `donation-transaction.verify`, `donation-transaction.cancel-decide`. Tambahkan: `program-disbursement.view`, `program-disbursement.disburse`, `program.view`, `program-campaign.view` |
| **Admin HR** | `leave-type.*`, `leave.*`, `attendance.*`, `amil.view`, `assignment.view` |

**Hasil yang diharapkan:** pesan *"Permission berhasil disimpan."* Kolom **Jumlah Permission**
sesuai dengan jumlah yang dicentang.

> Goals Tahunan dibuat oleh super-admin di file 06, sehingga Staf Program cukup `annual-goal.view`.

## 2. User — *Access → User*

Password semua user: **`Demo12345!`**

| Nama | Email |
|---|---|
| Admin Gerai Demo | admin.gerai@example.com |
| Staf Program Demo | staf.program@example.com |
| Approver Gerai Demo | approver.gerai@example.com |
| Approver Kota Demo | approver.kota@example.com |
| Approver Wilayah Satu Demo | approver.wilayah1@example.com |
| Approver Wilayah Dua Demo | approver.wilayah2@example.com |
| Keuangan Demo | keuangan@example.com |
| Admin HR Demo | admin.hr@example.com |
| Operator Sulbar Demo | operator.sulbar@example.com |

Setelah dibuat, **verifikasi email** setiap user (lihat [00-README.md](00-README.md) bagian 2).

**Uji negatif:**

| Aksi | Pesan yang diharapkan |
|---|---|
| Email `admin.gerai@example.com` dipakai lagi | Email sudah digunakan |
| Password `123` | Ditolak: password minimal 8 karakter |

## 3. Hak Akses Pengguna — *Access → Hak Akses Pengguna*

Klik user di daftar sebelah kiri. Di bagian **Role** pilih role lalu klik **Assign**. Di
bagian **Access Scope** pilih **Access Level** dan **Unit Organisasi**, lalu klik **Simpan**.

| User | Role | Access Level | Unit Organisasi | Mulai / Berakhir |
|---|---|---|---|---|
| Admin Gerai Demo | Admin Gerai | Local (City/Outlet) | Gerai Demo Panakkukang | kosong |
| Staf Program Demo | Staf Program | Local (City/Outlet) | Gerai Demo Panakkukang | kosong |
| Approver Gerai Demo | Approver SPP | Local (City/Outlet) | Gerai Demo Panakkukang | kosong |
| Approver Kota Demo | Approver SPP | Local (City/Outlet) | Kota Demo Makassar | kosong |
| Approver Wilayah Satu Demo | Approver SPP | Province | Wilayah Demo Sulsel | kosong |
| Approver Wilayah Dua Demo | Approver SPP | Province | Wilayah Demo Sulsel | kosong |
| Keuangan Demo | keuangan | Province | Wilayah Demo Sulsel | kosong |
| Admin HR Demo | Admin HR | Province | Wilayah Demo Sulsel | kosong |
| Operator Sulbar Demo | Admin Gerai | Province | Wilayah Demo Sulbar | kosong |

**Hasil yang diharapkan:** pesan *"Role berhasil di-assign."* dan *"Access scope berhasil
ditambahkan."* Di daftar user, label **Belum ada role** / **Belum ada scope** hilang.

> **Approver SPP** dihitung dari scope yang unitnya **tepat** di unit tahap approval.
> Approver Kota Demo harus memakai unit *Kota Demo Makassar*, bukan Gerai di bawahnya.

**Uji negatif:**

| Aksi | Hasil yang diharapkan |
|---|---|
| Access Level **Province**, Unit *Gerai Demo Panakkukang* | Unit organisasi harus bertipe [province] untuk access level PROVINCE. |
| Access Level **All Organization** | Isian Unit Organisasi tersembunyi (tidak perlu diisi) |
| Login sebagai `operator.sulbar@example.com`, buka Data Donatur setelah file 04 | Donatur Sulsel **tidak** terlihat |

## 4. Cek Cepat

Login sebagai `admin.gerai@example.com`, lalu buka *Data → Donatur*. Tabel harus terbuka tanpa
pesan "tidak diizinkan". Data masih kosong sampai file 04 diisi.

**Selesai.** Lanjut ke [03-data-amil.md](03-data-amil.md), [04-data-donatur.md](04-data-donatur.md),
[05-data-mustahik.md](05-data-mustahik.md), atau [06-program-dan-spp.md](06-program-dan-spp.md).
