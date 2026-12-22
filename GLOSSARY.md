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

## Penghimpunan

**Penghimpunan**:
Kegiatan menghimpun dana Zakat, Infaq, dan Sedekah dari Donatur maupun masyarakat umum, dijalankan oleh divisi Markom.
_Avoid_: Markom (sebagai nama konsep atau menu), fundraising

**Transaksi Penghimpunan**:
Satu penerimaan dana yang tercatat milik satu Organization Unit (Gerai, Wilayah, atau Pusat), terlihat oleh unit itu dan unit-unit di atasnya.
_Avoid_: Donasi (sendirian), pembayaran

**Zisco**:
Penghimpunan lewat wadah titipan yang isinya dijemput berkala: **Pundi Sedekah** dan **Kotak Amal**.
_Avoid_: Petugas Zisco (sebagai arti Zisco itu sendiri)

**Pundi Sedekah**:
Celengan yang dititipkan di rumah satu Donatur, dan isinya dicatat sebagai Transaksi Penghimpunan atas nama Donatur itu.
_Avoid_: Celengan, kaleng

**Kotak Amal**:
Kotak yang ditempatkan di lokasi umum dan dititipkan ke seorang Donatur bukan perorangan (masjid, instansi, warung, kantor). Isinya berasal dari banyak orang tak dikenal.
_Avoid_: Kotak Amal Digital (itu campaign online di donasi.wiz.or.id), kencleng

**Penjemputan**:
Pengambilan dan penghitungan isi satu **Pundi Sedekah** atau **Kotak Amal** oleh petugas, yang menghasilkan Transaksi Penghimpunan.
_Avoid_: Pickup, setoran

**Dana Tidak Terikat**:
Transaksi Penghimpunan yang tidak terikat ke Campaign mana pun. Tetap tercatat, tetapi tidak dihitung sebagai donasi diterima pada Program mana pun.
_Avoid_: Dana umum, unrestricted

**Jadwal Penjemputan**:
Rencana satu **Penjemputan** pada tanggal tertentu, dibuat otomatis sesuai periode Pundi Sedekah atau Kotak Amal, atau ditambah manual.
_Avoid_: Jadwal (sendirian), agenda

**Petugas Penjemputan**:
Amil yang ditugaskan pada satu **Jadwal Penjemputan**. Petugas melekat pada jadwal, bukan pada Pundi Sedekah atau Kotak Amal, sehingga bisa berganti setiap periode.
_Avoid_: Kurir, Zisco (sebagai sebutan orang)

**Petugas Langganan**:
Amil yang disarankan untuk mengisi Jadwal Penjemputan sebuah Pundi Sedekah atau Kotak Amal selama ia masih aktif di unit tersebut. Sifatnya opsional.
_Avoid_: Petugas tetap

**Jenis Dana**:
Penggolongan dana pada setiap Transaksi Penghimpunan: Zakat, Infaq/Sedekah Terikat, atau Infaq/Sedekah Tidak Terikat. Sedekah tidak menjadi jenis tersendiri.
_Avoid_: Jenis donasi, Sedekah (sebagai Jenis Dana)

**Metode Pembayaran**:
Cara dana diterima, dikelompokkan menjadi Tunai, E-Wallet/QRIS, dan Transfer Bank.
_Avoid_: Channel, payment gateway

**Rekening Penerimaan**:
Rekening bank atau akun merchant milik satu Organization Unit, tempat dana non-tunai masuk.
_Avoid_: Rekening (sendirian), no rek

**Verifikasi Keuangan**:
Penanda bahwa Keuangan sudah memastikan dana sebuah Transaksi Penghimpunan benar-benar diterima. Verifikasi tidak mengubah status Berhasil, dan tidak boleh dilakukan oleh pencatat transaksi itu sendiri.
_Avoid_: Approval, validasi

**Pengajuan Batal**:
Permintaan Amil, dengan alasan, agar sebuah Transaksi Penghimpunan dibatalkan. Bila Keuangan menyetujuinya, transaksi menjadi Dibatalkan. Bila Keuangan menolaknya, transaksi kembali Berhasil. Transaksi tidak pernah dihapus.
_Avoid_: Hapus transaksi, void, refund

**Transaksi Program**:
Transaksi Penghimpunan atas nama satu Donatur yang dicatat lewat CRM, untuk satu Jenis Dana dan paling banyak satu Campaign. Kalau Donatur menyerahkan beberapa Jenis Dana sekaligus, masing-masing dicatat sebagai Transaksi Program terpisah.
_Avoid_: Transaksi CRM, donasi program (sebagai istilah), Program (sendirian)

**Transaksi Zisco**:
Transaksi Penghimpunan yang lahir dari satu Penjemputan yang isinya tidak kosong, selalu Tunai dan berjenis Infaq/Sedekah Tidak Terikat. Transaksi Zisco dari Pundi Sedekah dihitung sebagai donasi Donatur pemilik pundi. Transaksi Zisco dari Kotak Amal tidak dihitung sebagai donasi Donatur tempat kotak itu dititipkan.
_Avoid_: Setoran pundi, hasil kotak

**Hamba Allah**:
Tanda pada satu Transaksi Program bahwa nama Donaturnya disembunyikan dari tampilan publik dan kwitansi. Donaturnya tetap tercatat.
_Avoid_: Donatur anonim, Orang Baik
