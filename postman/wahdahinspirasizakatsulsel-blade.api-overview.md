# API Overview — Wahdah Inspirasi Zakat (Portal)

Penjelasan singkat tiap grup endpoint di `wahdahinspirasizakatsulsel-blade.postman_collection.json` terhadap penggunaannya di web (Blade admin portal). Source of truth tetap `routes/api.php` — dokumen ini hanya ringkasan kontekstual, bukan pengganti kode.

## Format Tanggal & Uang
Setiap field tanggal/uang punya pasangan `{field}_formatted` untuk ditampilkan (`15 Desember 2026`, `15 Desember 2026, 15:12` WITA, `Rp. 5.000,-`). Untuk mengirim data, mengurutkan, atau menghitung, pakai field aslinya.

## Idempotency & Rate Limit
Semua `POST` yang membuat data wajib mengirim header `Idempotency-Key` (satu key unik per aksi, dikirim ulang dengan key yang sama saat retry). Tanpa header → `400`; key sama dengan body berbeda atau request pertama masih diproses → `409`; retry yang sah mengembalikan response pertama dengan header `Idempotency-Replayed: true`. Key berlaku 12 jam (`IDEMPOTENCY_TTL_HOURS`). Response `4xx` melepas key, jadi key yang sama boleh dipakai lagi setelah input diperbaiki.

Request tulis (`POST`/`PATCH`/`DELETE`) dibatasi 30 per menit per user (`RATE_LIMIT_API_WRITE_MAX`), lebih dari itu → `429` dengan header `Retry-After`. `GET` tidak dibatasi.

## Auth
`POST /auth/login`, `GET /auth/me`, `DELETE /auth/logout` — login/logout session user web, ambil data user yang sedang aktif untuk header/sidebar.

## Organization Units
CRUD + activate/deactivate + ancestors/descendants — kelola struktur wilayah organisasi (provinsi/cabang amil) yang dipakai sebagai filter/scope di hampir semua modul lain (dropdown pemilihan unit kerja).

## Countries / Provinces / Cities
Master data geografis untuk dropdown alamat di form (alamat amil, outlet, dll), tanpa delete — hanya activate/deactivate agar data lama tetap konsisten di record historis.

## Outlets
Master lokasi/cabang operasional tempat amil ditugaskan — dipakai di form assignment & employment.

## Positions
Master jabatan/amanah amil — dropdown di form assignment amil.

## Employment Types
Master jenis hubungan kerja (tetap/kontrak/relawan) — dropdown di form employment.

## Education Levels / Document Types
Master data pendidikan & jenis dokumen — dropdown di form riwayat pendidikan dan upload dokumen amil.

## Donatur Categories
CRUD + activate/deactivate (tanpa delete) master Kategori Donatur (Zakat, Infaq Tidak Terikat, Infaq Terikat) — checkbox di form Donatur dan dropdown di form Program.

## Donaturs — kategori
`POST /donaturs` wajib `donatur_category_ids` (minimal satu, kategori aktif). `PATCH` boleh mengirim ulang kategori nonaktif yang sudah melekat, tapi tidak boleh mengosongkan. Response memuat relationship `categories` (`meta.source`: `manual` atau `transaction`) dengan nama kategori di `included`. List bisa difilter `filter[donatur_category_id]`.

## Programs — kategori
`POST /programs` wajib `donatur_category_id` (satu kategori aktif); relationship `donatur-category` bernilai `null` untuk Program lama yang belum punya kategori.

## Program Monitoring
`GET /program-monitoring`, `GET /program-monitoring/{program}/campaigns` — isi halaman Dasbor Program: total dana diajukan/disetujui/tersalurkan per Program dan per Campaign, plus `meta.summary` untuk seluruh hasil filter. Hanya baca. Selama `meta.donation_available` bernilai `false`, donasi 0 berarti modul Transaksi Donasi belum ada.

## Roles / Permissions / Access Levels
Kelola role & permission sistem (menu Access → Role) — mengatur hak akses halaman/fitur apa yang tampil ke tiap user di web.

## Users / User Access
CRUD user login, assign role, dan atur scope akses (unit organisasi mana yang bisa dikelola user) — menu Access → User, menentukan siapa bisa login dan apa yang bisa dilihat/diubah.

## Amils (+ Addresses, Family Members, Educations, Certifications, Trainings, Documents, Avatar)
Profil lengkap amil (data personal, keluarga, riwayat pendidikan, sertifikasi, pelatihan, dokumen, foto) — halaman profil amil di web, diisi bertahap per tab/section form.

## Membership
Status keanggotaan amil (mulai/akhiri keanggotaan) — bagian dari lifecycle amil di halaman profil.

## Assignments
Penugasan amil ke unit/posisi tertentu, termasuk pindah tugas & set primary assignment — menu penempatan amil, juga dasar context switching.

## Employments
Riwayat hubungan kerja amil (mulai/akhiri) — tab riwayat kerja di profil amil.

## Context (`/me/...`)
Melihat & switch assignment aktif user yang sedang login (multi-role/multi-unit) — dropdown "ganti konteks kerja" di navbar web.

## Audit Logs
Read-only log histori perubahan data — menu Administration → Audit Trail, untuk investigasi siapa mengubah apa. Filter tanggal dibaca sebagai tanggal WITA; filter yang tidak valid (tanggal, `trace_id` bukan UUID, id bukan angka) ditolak `400 invalid_query_parameter`.

## User Activity Logs
Read-only Aktivitas user (login, buka menu, aksi, unduhan, akses ditolak) beserta IP dan perangkat — tab Aktivitas User di menu Administration → Audit Trail. Scope unit sama dengan Audit Logs; tanpa filter tanggal hanya 7 hari terakhir. Tautkan ke Audit Logs lewat `filter[trace_id]`.

## Notifications
Notifikasi milik user yang login (cuti, SPP, expiry reminder): daftar dengan `meta.unread_count`, tandai dibaca satu/semua — lonceng navbar web dan layar notifikasi Android. Teks selalu dalam bahasa user saat request.

## Device Tokens
Daftarkan/hapus token FCM HP Android (Perangkat Terdaftar) supaya user menerima Push. Panggil Register setelah login/token baru, Unregister sebelum logout. Logout-all juga menghapus semua perangkat.

## Leave Types / Leave Requests
Master jenis cuti + pengajuan/approve/reject cuti amil — modul HR cuti di web (form pengajuan + approval atasan).

## Attendances
Check-in/check-out & pencatatan non-kehadiran — modul HR presensi, dipakai di halaman absensi harian amil.

---

Semua endpoint ini dikonsumsi web Blade sebagai backend API (AJAX/fetch) untuk mengisi tabel, dropdown, dan form CRUD di tiap menu admin portal.
