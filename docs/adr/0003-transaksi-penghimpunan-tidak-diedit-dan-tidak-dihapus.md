# Transaksi Penghimpunan tidak pernah diedit atau dihapus, dan Verifikasi Keuangan terpisah dari status

Setelah disimpan, Transaksi Penghimpunan tidak bisa diedit, termasuk nominal, catatan, maupun tanda Hamba Allah, dan tidak pernah dihapus, baik hard maupun soft delete. Kesalahan input diperbaiki dengan **Pengajuan Batal** beralasan dari Amil. Keuangan memutuskan pengajuan itu: disetujui menjadi `cancelled`, ditolak kembali `success`. Transaksi yang benar lalu dicatat ulang. **Verifikasi Keuangan** disimpan sebagai penanda terpisah (`verified_at`/`verified_by`), bukan sebagai salah satu nilai status. Dengan begitu transaksi langsung dihitung sebagai Berhasil sejak dicatat (dashboard Program, auto-add Kategori Donatur), sementara Keuangan tetap punya jejak mana yang sudah dicocokkan dengan kas atau mutasi rekening. Alasannya, data finansial yang sudah dilihat Donatur, Keuangan, dan auditor tidak boleh berubah diam-diam, dan setiap koreksi harus menyisakan dua baris yang bisa ditelusuri.

## Considered Options

- **Edit langsung, diawasi Audit Trail**: lebih ringan bagi Amil, tetapi nominal yang sudah diverifikasi atau sudah tercetak di kwitansi bisa berubah, dan total laporan periode lalu ikut bergeser.
- **Verifikasi sebagai tahap status (`pending` → `verified`)**: transaksi baru dihitung setelah Keuangan memverifikasi. Ditolak karena user ingin transaksi langsung Berhasil, dan Keuangan sering memverifikasi beberapa hari kemudian.

## Consequences

Tidak ada route atau endpoint update maupun delete untuk transaksi, dan developer berikutnya jangan menambahkannya. Koreksi nominal hasil Penjemputan dicatat sebagai transaksi pengganti yang menunjuk jadwal yang sama, tanpa membuka ulang jadwalnya. Kalau suatu saat dibutuhkan "edit", wujudnya tetap batal + catat ulang.
