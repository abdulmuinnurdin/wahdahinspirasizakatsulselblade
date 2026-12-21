# Notifikasi disimpan sebagai translation key, diterjemahkan saat dibaca

Notifikasi di tabel `notifications` tidak menyimpan teks jadi. Yang disimpan adalah translation key dan params-nya (mis. `{"key":"notification.leave.approved","params":{...}}`), lalu diterjemahkan dengan bahasa user saat ditampilkan di web atau dikembalikan oleh API. Params juga tidak boleh berisi teks yang sudah diterjemahkan: label seperti jenis sumber expiry reminder ikut disimpan sebagai key. Dengan begitu, riwayat Notifikasi selalu tampil dalam bahasa user saat ini, walaupun user mengganti bahasa setelah Notifikasi dikirim, dan Notifikasi yang dibuat oleh cron/queue tidak terkunci pada bahasa default.

Push ke HP lewat FCM adalah pengecualian: HP butuh teks jadi, jadi title dan body Push dirender saat dikirim dengan bahasa penerima (`users.language`, atau bahasa default kalau kosong).

## Considered Options

- **Simpan teks jadi saat dikirim**: lebih sederhana dan tidak bergantung pada file terjemahan, tetapi riwayat tetap dalam bahasa lama setelah user mengganti bahasa, dan Notifikasi dari cron mudah terkunci pada bahasa default.
- **Terjemahkan di client (web/Android)**: server hanya mengirim key, tetapi file terjemahan harus diduplikasi dan disinkronkan di Android.

## Consequences

Translation key yang pernah dipakai Notifikasi tidak boleh dihapus atau diganti namanya selama Notifikasi lama masih tersimpan (retensi 365 hari). Kalau key harus diubah, key lama dipertahankan sampai Notifikasi terakhir yang memakainya terhapus. Params harus berupa nilai mentah (nama, tanggal, kode), bukan teks hasil `__()`.
