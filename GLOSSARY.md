# Wahdah Inspirasi Zakat (Portal)

Portal pengelolaan zakat: Amil, Donatur, Mustahik, program penyaluran, dan Audit Trail-nya, berjenjang per Organization Unit.

## Audit

**Audit Trail**:
Catatan gabungan **Aktivitas** dan **Perubahan Data** yang dapat ditelusuri ulang dan tidak pernah diubah.
_Avoid_: Audit (sendirian), log

**Aktivitas**:
Sesuatu yang dilakukan atau dicoba oleh **Pelaku** (login, membuka menu, mengunduh, menyimpan), berhasil, ditolak, maupun gagal, beserta IP address-nya.
_Avoid_: Activity log, klik, akses

**Perubahan Data**:
Perubahan yang benar-benar tersimpan pada sebuah **Data Terkait**, beserta nilai sebelum dan sesudahnya. Aktivitas yang gagal tidak menghasilkan Perubahan Data.
_Avoid_: Audit log, mutasi, history

**Pelaku**:
User yang melakukan **Aktivitas** atau **Perubahan Data**, atau "Sistem" bila dilakukan scheduler/queue.
_Avoid_: Actor, user (sendirian), operator

**Subjek**:
User yang terkena dampak sebuah **Perubahan Data**, mis. user yang diberi role atau dicabut aksesnya.
_Avoid_: Target, korban

**Data Terkait**:
Record yang dibuka, dikenai aksi, atau diubah oleh **Pelaku**, mis. satu Mustahik.
_Avoid_: Auditable, objek, entitas

**Unit Pemilik Log**:
Organization Unit tempat sebuah baris **Audit Trail** dicatat: unit **Data Terkait** saat kejadian, atau unit assignment aktif **Pelaku** bila tidak ada Data Terkait. Tidak ikut berubah bila datanya pindah unit.
_Avoid_: Unit sekarang, unit pelaku (sebagai aturan umum)

## Akun

**Akun Terhapus**:
User yang sudah dihapus tetapi datanya tetap disimpan, supaya **Audit Trail** tetap bisa menyebut siapa **Pelaku** dan **Subjek**-nya. Akun ini tidak bisa login atau dipulihkan, dan emailnya tidak bisa dipakai lagi.
_Avoid_: User nonaktif, user dihapus permanen

## Notifikasi

**Notifikasi**:
Pemberitahuan untuk satu user tentang kejadian yang perlu ia ketahui atau tindak lanjuti, tersimpan dan bisa dibaca ulang di web maupun Android selama masa retensinya. Tampil dalam bahasa user saat dibaca. **Pelaku** tidak menerima Notifikasi dari aksinya sendiri, dan **Akun Terhapus** tidak menerima Notifikasi.
_Avoid_: Alert, pesan, inbox

**Push**:
Salinan **Notifikasi** yang dikirim ke **Perangkat Terdaftar** lewat FCM, dengan teks dalam bahasa penerima saat dikirim.
_Avoid_: Notifikasi Android, FCM (sebagai nama konsep)

**Perangkat Terdaftar**:
HP yang token FCM-nya tercatat untuk seorang user. Satu user boleh punya banyak, dan satu token hanya milik satu user.
_Avoid_: Device, token (sendirian)
