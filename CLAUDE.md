# Project: Wahdah inspirasi zakat (Portal)

## Skill wajib
- SELALU Gunakan SKILL `./.claude/skills/laravel-best-practices-1.0.6-v1` sebelum menulis kode.
- Untuk setiap task yang menyentuh kode backend (endpoint, service, repository, model, FormRequest, query), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-folder/SKILL.md`, dan kode (log) sesuai skill `./.claude/skills/msd-laravel-logging/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat API, WAJIB baca dan terapkan `./.claude/skills/msd-laravel-jsonapi/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat atau mengubah test (Unit/Feature), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-testing/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat atau mengubah halaman admin Blade (form + tabel CRUD, icon, toast/notifikasi), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-admin-ui/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang melakukan lebih dari satu insert/update/delete yang harus atomic (DB transaction, rollback, deadlock, retry), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-db-transaction/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang mengubah data sensitif (saldo, kuota, stok) yang bisa diakses bersamaan, WAJIB baca dan terapkan `./.claude/skills/msd-laravel-row-locking/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat endpoint API yang bisa dipanggil berulang oleh bot/client otomatis (rate limit, throttle, queue job berat seperti email/notifikasi), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-rate-limiting/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat endpoint POST/create yang insert data (idempotency key, cegah duplicate dari retry), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-idempotency/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat job queue yang menyentuh resource yang bisa didispatch dobel (ShouldBeUnique, unique job), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-queue-uniqueness/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat fitur import/insert data dalam jumlah banyak (bulk insert, chunking), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-bulk-insert/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat job/command deteksi drift data finansial (rekonsiliasi saldo), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-balance-reconciliation/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat/mengubah halaman Blade (view, layout, partial, component) atau teks yang tampil ke user, WAJIB baca dan terapkan `./.claude/skills/msd-laravel-i18n/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang menyentuh mekanisme storage atau upload file (simpan file, validasi mime/size, hapus file lama, download dokumen privat), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-upload/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang mengubah/membuat model data finansial atau sensitif (jejak siapa mengubah apa), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-audit-trail/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat/mengubah fitur cetak atau download PDF (kwitansi, sertifikat, invoice), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-pdf-generation/SKILL.md` sebelum menulis kode.
- Untuk setiap task mengirim notifikasi ke user (email, WhatsApp, SMS, OTP, reminder), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-notification/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang memakai broadcasting/real-time (websocket, Reverb, live dashboard), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-broadcasting/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang memakai cache (`Cache::remember`/`get`/`put`, cache master data atau query berat), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-caching/SKILL.md` sebelum menulis kode.
- Untuk setiap task integrasi payment gateway (webhook/callback pembayaran, status transaksi), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-payment-gateway/SKILL.md` sebelum menulis kode.
- Untuk setiap task terkait role/permission/hak akses/Policy, WAJIB baca dan terapkan `./.claude/skills/msd-laravel-authorization/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang menyentuh data hierarkis/tree (Organization Unit, parent-child, closure table, ancestor/descendant), WAJIB baca dan terapkan `./.claude/skills/msd-laravel-hierarchical-data/SKILL.md` sebelum menulis kode.
- Untuk setiap task membuat/mengubah fitur export Excel/CSV, WAJIB baca dan terapkan `./.claude/skills/msd-laravel-export/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang menyimpan/membuat field sensitif (email, no_hp/phone, NIK) ke database, WAJIB baca dan terapkan `./.claude/skills/msd-laravel-encrypt/SKILL.md` sebelum menulis kode.
- Untuk setiap task yang membuat/mengubah route atau Controller halaman Blade dengan parameter ID di URL (route model binding, link ke halaman detail/edit), atau menambah field ID di response API yang dipakai membangun link halaman tersebut, WAJIB baca dan terapkan `./.claude/skills/msd-laravel-url/SKILL.md` sebelum menulis kode.
- SEBELUM setiap git commit, WAJIB terapkan `./.claude/skills/msd-laravel-pint/SKILL.md` — jalankan `php vendor/bin/pint {file/folder}` hanya untuk file PHP yang masuk commit tersebut, lalu jalankan ulang test relevan.
- Untuk setiap task fix/fitur, WAJIB terapkan `./.claude/skills/msd-laravel-auto-commit/SKILL.md` sejak awal — buat/pilih branch `feat/...` atau `fix/...` dari `dev-abdulmuin` SEBELUM menulis kode (docs/chore/config kecil langsung di `dev-abdulmuin`); setiap satu perubahan berarti (satu tujuan) selesai DAN test relevannya lolos (hijau), commit otomatis ke branch itu SEBELUM lanjut ke perubahan berikutnya, jangan menunggu satu fitur selesai. Perubahan pada fitur yang sudah ada (mis. MasterData) di-commit terpisah dari fitur baru. Setelah seluruh fitur/fix selesai dan test hijau, merge otomatis (`--no-ff`) ke `dev-abdulmuin` lalu hapus branch lokalnya; jangan push. Tidak perlu menunggu instruksi eksplisit, kecuali saya bilang sebaliknya untuk task itu.
- Untuk setiap class baru, WAJIB tulis docblock class: untuk apa class itu ada. Untuk setiap method baru yang tidak jelas dari namanya atau panjangnya 12 baris lebih, WAJIB tulis docblock 1–3 baris: tujuan, efek samping, dan kapan ditolak/exception. Jangan mengulang nama method atau hanya menulis `@param`/`@return`. Method standar framework (`rules()`, `authorize()`, `up()`, `down()`, `definition()`) tidak perlu. Kalau perilaku method berubah, perbarui docblock-nya di commit yang sama.
- Di awal jawaban, sebutkan skill yang dipakai.

## Gaya jawaban
- Bahasa Indonesia, istilah teknis tetap English. Balas English jika saya menulis English.
- Langsung ke inti, tanpa basa-basi.

## Agent skills

### Issue tracker

Spec dan ticket berupa file markdown lokal di `docs/prd/` (privat, di-gitignore), bukan GitHub Issues. See `docs/agents/issue-tracker.md`.

### Triage labels

Lima label default, ditulis sebagai baris `Status:` di file ticket. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: `GLOSSARY.md` + `docs/adr/` di root repo. See `docs/agents/domain.md`.
