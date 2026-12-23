<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Business Error Messages
    |--------------------------------------------------------------------------
    |
    | Pesan error bisnis/validasi dari Service, Controller, FormRequest, dan
    | JsonApiErrors (field `detail` JSON:API). Key wajib 1:1 sama dengan
    | resources/lang/en/errors.php sesuai msd-laravel-i18n §2. Kode BR-xxx
    | di komentar = rujukan aturan bisnis di PRD.
    |
    */

    'auth' => [
        'invalid_credentials' => 'Email atau kata sandi salah.',
    ],

    'json_api' => [
        'type_mismatch' => 'Tipe resource tidak sesuai endpoint.',
        'unsupported_media_type' => 'Gunakan application/vnd.api+json tanpa parameter selain ext dan profile.',
        'unauthenticated' => 'Kredensial tidak valid atau token tidak ditemukan.',
        'forbidden' => 'Anda tidak berhak mengakses data ini.',
        'server_error' => 'Terjadi kesalahan pada server.',
    ],

    'activity' => [
        // §25 D-04: unduhan dokumen privat ditolak bila pencatatan Audit Trail gagal.
        'download_unavailable' => 'Unduhan tidak dapat diproses saat ini karena pencatatan audit gagal. Silakan coba lagi beberapa saat lagi.',
    ],

    'idempotency' => [
        'key_required' => 'Header Idempotency-Key wajib diisi (maksimal 255 karakter).',
        'key_reused' => 'Idempotency-Key sudah dipakai untuk request lain.',
        'still_processing' => 'Permintaan yang sama masih diproses. Coba lagi sebentar lagi.',
    ],

    'locale' => [
        'unsupported' => 'Bahasa tidak didukung.',
    ],

    'scope' => [
        'donatur_create' => 'Anda tidak berhak membuat Donatur di Gerai tersebut.',
        'donatur_move' => 'Anda tidak berhak memindahkan Donatur ke Gerai tersebut.',
        'mustahik_create' => 'Anda tidak berhak membuat Mustahik di Gerai tersebut.',
        'mustahik_move' => 'Anda tidak berhak memindahkan Mustahik ke Gerai tersebut.',
        'campaign_create' => 'Anda tidak berhak membuat Kampanye di Program tersebut.',
        'program_create' => 'Anda tidak berhak membuat Program di Unit Organisasi tersebut.',
        'program_move' => 'Anda tidak berhak memindahkan Program ke Unit Organisasi tersebut.',
        'disbursement_submit' => 'Anda tidak berhak mengajukan SPP untuk Kegiatan tersebut.',
    ],

    'location' => [
        'outlet_not_found' => 'Gerai tidak ditemukan.',
        'city_mismatch' => 'Kota harus sesuai dengan Gerai yang dipilih.',
        'province_mismatch' => 'Provinsi harus sesuai dengan Kota yang dipilih.',
        'country_mismatch' => 'Negara harus sesuai dengan Provinsi yang dipilih.',
    ],

    'donatur' => [
        'type_inactive' => 'Jenis Donatur tidak ditemukan atau sudah nonaktif.',  // BR-DNT-01
        'business_field_required' => 'Bidang Usaha wajib diisi untuk Pekerjaan bertipe pengusaha.',  // BR-DNT-09 / BR-MHK
        'category_inactive' => 'Kategori Donatur tidak ditemukan atau sudah nonaktif.',  // BR-DNT-16
        'category_fund_type_cannot_deactivate' => 'Kategori ini dipakai sebagai Jenis Dana transaksi penghimpunan, sehingga tidak dapat dinonaktifkan.',  // BR-DNT-24
    ],

    'payment_method' => [
        'cash_cannot_deactivate' => 'Metode Tunai dipakai setiap transaksi Zisco, sehingga tidak dapat dinonaktifkan.',  // BR-PHM-03
    ],

    'receiving_account' => [
        'unit_out_of_scope' => 'Unit ini di luar cakupan akses Anda.',  // BR-PHM-01/03
        'payment_method_invalid' => 'Metode pembayaran harus non-tunai dan aktif.',  // BR-PHM-01/03
    ],

    'donation_transaction' => [
        'choose_unit' => 'Pilih unit pemilik transaksi, karena Anda tidak punya amanah aktif.',  // BR-PHM-02
        'unit_out_of_scope' => 'Unit ini di luar cakupan akses Anda.',  // BR-PHM-01
        'donatur_invalid' => 'Donatur tidak ditemukan atau di luar cakupan akses Anda.',  // BR-PHM-17
        'campaign_invalid' => 'Kampanye tidak aktif atau bukan milik Program unit ini maupun unit di atasnya.',  // BR-PHM-18
        'fund_type_locked' => 'Jenis Dana mengikuti kategori Program dari Kampanye ini dan tidak bisa diganti.',  // BR-PHM-19
        'fund_type_invalid' => 'Jenis Dana tidak sesuai. Dengan Kampanye pilih Zakat atau Infaq Terikat; tanpa Kampanye pilih Zakat atau Infaq Tidak Terikat.',  // BR-PHM-19
        'payment_method_invalid' => 'Metode pembayaran tidak ditemukan atau nonaktif.',  // BR-PHM-03
        'cash_without_account' => 'Metode Tunai tidak memakai rekening penerimaan.',  // BR-PHM-03
        'receiving_account_invalid' => 'Pilih rekening penerimaan aktif dengan metode yang sama, milik unit transaksi atau unit di atasnya.',  // BR-PHM-04/22
        'proof_already_attached' => 'Bukti transfer sudah dilampirkan dan tidak bisa diganti.',  // BR-PHM-22, ADR 0003
        'proof_on_cancelled' => 'Transaksi yang sudah dibatalkan tidak bisa diberi bukti transfer.',  // BR-PHM-22
        'receipt_on_cancelled' => 'Transaksi yang sudah dibatalkan tidak bisa dicetak kwitansinya.',  // §15 CR-C-02
        'invalid_filter' => 'Nilai filter :filter tidak dikenal.',
        // Verifikasi Keuangan (BR-PHM-25)
        'verify_not_found' => 'Transaksi tidak ditemukan atau di luar cakupan verifikasi Anda.',
        'verify_own_transaction' => 'Anda tidak bisa memverifikasi transaksi yang Anda catat sendiri.',
        'verify_cancelled' => 'Transaksi yang sudah dibatalkan tidak bisa diverifikasi.',
        'verify_already_verified' => 'Transaksi ini sudah diverifikasi.',
    ],

    'donation_transaction_cancellation' => [
        'already_requested' => 'Transaksi ini masih punya Pengajuan Batal yang belum diputuskan.',  // §4.6
        'already_cancelled' => 'Transaksi ini sudah dibatalkan.',  // BR-PHM-26
        'already_decided' => 'Pengajuan Batal ini sudah diputuskan.',  // BR-PHM-27
        'own_request' => 'Anda tidak bisa memutuskan Pengajuan Batal yang Anda ajukan sendiri.',  // BR-PHM-27
    ],

    'zisco_container' => [
        'unit_out_of_scope' => 'Unit ini di luar cakupan akses Anda.',  // BR-PHM-01
        'unit_required' => 'Anda belum punya amanah aktif. Pilih unit pemilik.',  // BR-PHM-02
        'donatur_out_of_scope' => 'Donatur tidak ditemukan atau di luar cakupan akses Anda.',  // BR-PHM-05
        'kotak_amal_individual' => 'Kotak Amal hanya dapat dititipkan ke Donatur yang jenisnya bukan Individu.',  // BR-PHM-05
        'collector_not_in_unit' => 'Petugas Langganan harus Amil dengan amanah aktif di unit pemilik atau unit di bawahnya.',  // BR-PHM-11/13
        'not_active' => 'Pundi/Kotak ini sudah tidak aktif, sehingga tidak dapat diubah dan statusnya tidak dapat kembali ke Aktif.',  // BR-PHM-07
    ],

    'pickup_schedule' => [
        'unit_out_of_scope' => 'Unit ini di luar cakupan akses Anda.',  // BR-PHM-01
        'container_out_of_scope' => 'Pundi/Kotak tidak ditemukan atau di luar cakupan akses Anda.',  // BR-PHM-01
        'container_not_active' => 'Hanya Pundi/Kotak yang aktif yang dapat dijadwalkan.',  // BR-PHM-12
        'open_schedule_exists' => 'Pundi/Kotak ini sudah punya jadwal terbuka. Ubah tanggal jadwal itu, bukan membuat jadwal baru.',  // BR-PHM-12
        'not_open' => 'Jadwal ini sudah selesai atau ditunda, sehingga tidak dapat diubah.',  // BR-PHM-13
        'collector_not_in_unit' => 'Petugas harus Amil dengan amanah aktif di unit pemilik Pundi/Kotak atau unit di bawahnya.',  // BR-PHM-13
    ],

    'pickup_result' => [
        'already_recorded' => 'Hasil jadwal ini sudah dicatat. Satu jadwal hanya bisa diselesaikan sekali.',  // BR-PHM-15
        'collector_changed' => 'Petugas jadwal ini sudah diganti, sehingga Anda tidak lagi bisa mencatat hasilnya.',  // BR-PHM-14
        'collector_required' => 'Jadwal ini belum punya petugas. Pilih petugas yang menjemput.',  // BR-PHM-14
        'collector_not_in_unit' => 'Petugas penjemput harus Amil dengan amanah aktif di unit pemilik Pundi/Kotak atau unit di bawahnya.',  // BR-PHM-13
        'collector_self_only' => 'Petugas hanya bisa mencatat hasil atas namanya sendiri.',  // BR-PHM-14
    ],

    'pickup_correction' => [
        'not_completed' => 'Koreksi hanya bisa dicatat untuk jadwal yang sudah Selesai.',  // BR-PHM-28
        'counted_transaction_exists' => 'Jadwal ini masih punya transaksi yang belum dibatalkan. Ajukan pembatalan transaksi lama dan tunggu disetujui sebelum mencatat koreksi.',  // BR-PHM-28
    ],

    'assignment' => [
        'no_membership' => 'Amil belum punya keanggotaan aktif.',  // BR-MEM-06
        'position_not_eligible' => 'Jabatan ini tidak diizinkan untuk level unit organisasi tujuan.',  // BR-POS-04
        'ends_before_starts' => 'Tanggal berakhir tidak boleh lebih awal daripada tanggal mulai.',  // BR-ASG-09
        'ended_cannot_be_primary' => 'Amanah yang sudah berakhir tidak bisa dijadikan utama.',
        'duplicate_active_in_unit' => 'Amil sudah punya amanah aktif di unit ini.',  // BR-ASG-03
        'ended_for_attendance' => 'Amanah ini sudah berakhir, tidak dapat dipakai untuk absensi.',  // AC-ATT-02
        'context_invalid' => 'Amanah tidak ditemukan, bukan milik Anda, atau tidak aktif.',
    ],

    'employment' => [
        'active_exists' => 'Amil ini sudah punya hubungan kerja aktif — akhiri dulu sebelum membuat yang baru.',  // BR-EMP-06
    ],

    'membership' => [
        'already_exists' => 'Amil ini sudah memiliki keanggotaan.',  // BR-MEM-01
    ],

    'leave' => [
        'end_before_start' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
        'processed_cannot_delete' => 'Pengajuan cuti yang sudah diproses tidak dapat dihapus.',  // BR-LEAVE-05
        'already_processed' => 'Pengajuan cuti ini sudah diproses sebelumnya.',  // BR-LEAVE-05
    ],

    'upload' => [
        'avatar_not_image' => 'Berkas foto profil tidak dapat diproses sebagai gambar.',
    ],

    'organization_unit' => [
        'parent_required' => 'Unit bertipe :type harus memiliki induk.',  // BR-ORG-02/03/04
        'parent_type_invalid' => 'Unit bertipe :type harus memiliki induk bertipe salah satu dari: :allowed.',  // BR-ORG-11/12
        'no_parent_allowed' => 'tidak ada (unit ini harus menjadi root)',
        'column_required' => ':column wajib diisi untuk unit bertipe :type.',
        'column_forbidden' => ':column tidak boleh diisi untuk unit bertipe :type.',
        'name_taken' => 'Nama unit organisasi ":name" sudah digunakan.',
        'code_taken' => 'Kode unit organisasi ":code" sudah digunakan.',
        'self_parent' => 'Unit tidak boleh menjadi induk dari dirinya sendiri.',
        'circular' => 'Induk baru menyebabkan hierarki melingkar.',
    ],

    'disbursement' => [
        'only_approved_can_disburse' => 'Hanya SPP berstatus Disetujui yang bisa ditandai Dicairkan.',
        'not_in_approval' => 'SPP ini sudah tidak dalam proses persetujuan.',
        'not_approver' => 'Anda bukan pemberi persetujuan pada tahap SPP yang sedang berjalan.',
        'edit_locked' => 'SPP hanya bisa diubah sebelum ada keputusan pemberi persetujuan.',  // BR-PRG-14
        'no_unit' => 'Anda belum memiliki unit organisasi aktif, sehingga tidak bisa mengajukan SPP.',
        'choose_unit' => 'Pilih unit organisasi pengaju (Anda terdaftar di lebih dari satu unit).',
        'unit_not_owned' => 'Unit pengaju harus salah satu unit organisasi Anda sendiri.',
    ],

    'role' => [
        'super_admin_update' => 'Peran super-admin tidak dapat diubah.',
        'super_admin_delete' => 'Peran super-admin tidak dapat dihapus.',
        'in_use' => 'Peran masih dipakai oleh pengguna lain, cabut semua penetapannya terlebih dahulu.',
    ],

    'user' => [
        'cannot_delete_self' => 'Pengguna tidak dapat menghapus akun sendiri.',
        'linked_to_amil' => 'Pengguna masih terhubung dengan data Amil sehingga tidak dapat dihapus.',
    ],

    'user_access' => [
        'outside_own_scope' => 'Anda tidak dapat memberi cakupan akses di luar cakupan yang Anda miliki sendiri.',
        'all_level_without_unit' => 'Tingkat akses ALL tidak boleh menyertakan unit organisasi.',  // BR-ACC-04
        'unit_required' => 'Unit organisasi wajib diisi untuk tingkat akses ini.',
        'unit_type_invalid' => 'Unit organisasi harus bertipe :types untuk tingkat akses :level.',
    ],

];
