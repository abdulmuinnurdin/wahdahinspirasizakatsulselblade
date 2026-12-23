# User dihapus dengan soft delete, dan emailnya tidak bisa dipakai lagi

Menghapus user hanya menandainya terhapus (soft delete), tidak pernah menghapus barisnya. Akun itu tidak bisa login, session dan token API-nya dicabut, dan tidak ada fitur restore. Dengan begitu, setiap baris Audit Trail tetap menunjuk ke Pelaku dan Subjek yang jelas: hard delete dulu mengosongkan `actor_id` lewat foreign key, sehingga yang tersisa hanya nama, dan dua orang bernama sama tidak bisa dibedakan. Index unik email tetap mencakup user terhapus, sehingga email tidak bisa dipakai lagi untuk akun baru. Ini sengaja: satu email tidak boleh merujuk ke dua orang di Audit Trail.

## Considered Options

- **Hard delete, dengan ID di audit tanpa foreign key**: baris audit tidak ikut berubah, tetapi identitas pelaku tetap tidak bisa dibaca setelah user hilang.
- **Soft delete, dengan email boleh dipakai lagi** (index unik hanya untuk user aktif): lebih longgar bagi admin, tetapi satu email bisa merujuk ke dua orang berbeda.

## Consequences

Admin yang salah menghapus user harus membuat akun baru dengan email lain. Pesan validasinya sengaja generik ("Email sudah digunakan"), supaya keberadaan akun lama tidak bocor.
