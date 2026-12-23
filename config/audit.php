<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Field Sensitif
    |--------------------------------------------------------------------------
    |
    | Nilai field ini tidak pernah disimpan maupun ditampilkan di Audit Trail. Yang
    | tampil hanya keterangan bahwa field tersebut diisi/diubah dan oleh siapa.
    | Setiap kolom baru dengan cast `encrypted` pada model yang diaudit wajib
    | didaftarkan di sini beserta labelnya di
    | resources/lang/{id,en}/administration.php (audit_logs.sensitive_fields).
    |
    */

    'sensitive_fields' => [
        'nik',
        'npwp',
        'no_kk',
        'phone',
        'whatsapp_number',
        'email',
    ],

    /*
    |--------------------------------------------------------------------------
    | Field Tersamar 4 Digit Terakhir
    |--------------------------------------------------------------------------
    |
    | Nilai field ini disimpan di Audit Trail hanya 4 digit terakhirnya, mis.
    | `****1234` (§25 D-11, nomor rekening). Berbeda dari sensitive_fields, nilai
    | tersamar tetap tampil di UI, API, dan export supaya perubahannya terbaca.
    |
    */

    'last_four_fields' => [
        'account_number',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pembersihan Baris Lama (audit:scrub-sensitive)
    |--------------------------------------------------------------------------
    |
    | Jumlah baris audit_logs yang diperiksa per batch (satu transaction per
    | batch) saat membersihkan nilai field sensitif di baris lama (§25 D-08).
    |
    */

    'scrub_chunk_size' => (int) env('AUDIT_SCRUB_CHUNK_SIZE', 500),

    /*
    |--------------------------------------------------------------------------
    | Kunci HMAC Email (email_hash)
    |--------------------------------------------------------------------------
    |
    | Kunci HMAC-SHA256 untuk email_hash di file log dan audit (BR-ACT-05, §25
    | D-01), lewat App\Support\EmailHash. Sengaja terpisah dari APP_KEY. Kosong =
    | email_hash tidak dicatat sama sekali (fail safe) + peringatan di channel urgent.
    | Mengganti kunci memutus pengelompokan dengan hash lama.
    |
    */

    'hash_key' => env('AUDIT_HASH_KEY', ''),

    /*
    |--------------------------------------------------------------------------
    | Aktivitas User (user_activity_logs) — kunci metadata yang diizinkan
    |--------------------------------------------------------------------------
    |
    | BR-ACT-04: allowlist, bukan daftar larangan. Kunci lain dibuang diam-diam
    | oleh App\Http\Services\UserActivityLogger. Jangan tambahkan kunci yang bisa
    | berisi request body, query string, password, OTP, token, ID terenkripsi dari
    | URL, email, atau telepon. `filters` hanya menyimpan NAMA filter, bukan nilai.
    |
    */

    'activity_metadata_keys' => [
        'replayed',
        'reason_code',
        'file_type',
        'export_rows',
        'filters',
        // Kategori `auth`: jalur login / cara verifikasi 2FA (password, two_factor, remember, totp, ...).
        'via',
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu untuk Akses Menu (page.viewed) — satu-satunya pemetaan route → menu
    |--------------------------------------------------------------------------
    |
    | FR-ACT-03: `menu_key` => ['label' => kunci lang, 'routes' => nama route].
    | Middleware RecordPageView menyimpan `menu_key`; halaman Audit menampilkan
    | label-nya lewat App\Support\AuditMenu::label() dalam bahasa user. Label memakai
    | kunci lang sidebar yang sudah ada. Halaman tambah/detail/ubah ikut menu induknya
    | (pola route tetap membedakannya). Route halaman ber-auth yang belum terdaftar di
    | sini tetap tercatat dengan nama route-nya, tetapi gagal di
    | Tests\Feature\Http\Middleware\RecordPageViewRouteGuardTest.
    |
    */

    'menus' => [
        'dashboard' => ['label' => 'common.dashboard', 'routes' => ['dashboard', 'home']],
        'tutorial.index' => ['label' => 'tutorial.page_title', 'routes' => ['tutorial.index', 'tutorial.show']],
        'notifications.index' => ['label' => 'notification.inbox.entity', 'routes' => ['notifications.index']],
        'profile.edit' => ['label' => 'profile.title', 'routes' => ['profile.edit']],

        'access.users' => ['label' => 'access.users.entity', 'routes' => ['access.users']],
        'access.roles' => ['label' => 'access.roles.entity', 'routes' => ['access.roles']],
        'access.user-accesses' => ['label' => 'access.user_accesses.entity', 'routes' => ['access.user-accesses']],

        'master-data.countries' => ['label' => 'master-data.countries.entity', 'routes' => ['master-data.countries']],
        'master-data.provinces' => ['label' => 'master-data.provinces.entity', 'routes' => ['master-data.provinces']],
        'master-data.cities' => ['label' => 'master-data.cities.entity', 'routes' => ['master-data.cities']],
        'master-data.outlets' => ['label' => 'master-data.outlets.entity', 'routes' => ['master-data.outlets']],
        'master-data.organization-units' => ['label' => 'master-data.organization_units.entity', 'routes' => ['master-data.organization-units']],
        'master-data.positions' => ['label' => 'master-data.positions.entity', 'routes' => ['master-data.positions']],
        'master-data.employment-types' => ['label' => 'master-data.employment_types.entity', 'routes' => ['master-data.employment-types']],
        'master-data.education-levels' => ['label' => 'master-data.education_levels.entity', 'routes' => ['master-data.education-levels']],
        'master-data.document-types' => ['label' => 'master-data.document_types.entity', 'routes' => ['master-data.document-types']],
        'master-data.donatur-types' => ['label' => 'master-data.donatur_types.entity', 'routes' => ['master-data.donatur-types']],
        'master-data.donatur-categories' => ['label' => 'master-data.donatur_categories.entity', 'routes' => ['master-data.donatur-categories']],
        'master-data.occupations' => ['label' => 'master-data.occupations.entity', 'routes' => ['master-data.occupations']],
        'master-data.business-fields' => ['label' => 'master-data.business_fields.entity', 'routes' => ['master-data.business-fields']],
        'master-data.payment-methods' => ['label' => 'master-data.payment_methods.entity', 'routes' => ['master-data.payment-methods']],
        'master-data.receiving-accounts' => ['label' => 'master-data.receiving_accounts.entity', 'routes' => ['master-data.receiving-accounts']],
        'master-data.program-clusters' => ['label' => 'master-data.program_clusters.entity', 'routes' => ['master-data.program-clusters']],
        'master-data.program-fields' => ['label' => 'master-data.program_fields.entity', 'routes' => ['master-data.program-fields']],
        'master-data.asnaf-categories' => ['label' => 'master-data.asnaf_categories.entity', 'routes' => ['master-data.asnaf-categories']],
        'master-data.fund-sources' => ['label' => 'master-data.fund_sources.entity', 'routes' => ['master-data.fund-sources']],
        'master-data.distribution-types' => ['label' => 'master-data.distribution_types.entity', 'routes' => ['master-data.distribution-types']],

        'program.annual-goals' => ['label' => 'program.annual_goals.menu', 'routes' => ['program.annual-goals']],
        'program.programs' => ['label' => 'program.programs.menu', 'routes' => ['program.programs']],
        'program.campaigns' => ['label' => 'program.campaigns.menu', 'routes' => ['program.campaigns']],
        'program.disbursements' => ['label' => 'program.disbursements.menu', 'routes' => ['program.disbursements']],
        'program.monitoring' => ['label' => 'program.monitoring.menu', 'routes' => ['program.monitoring']],

        'penghimpunan.program-transactions.index' => ['label' => 'penghimpunan.program_transactions.menu', 'routes' => [
            'penghimpunan.program-transactions.index',
            'penghimpunan.program-transactions.create',
            'penghimpunan.program-transactions.show',
        ]],
        'penghimpunan.cancellation-requests.index' => ['label' => 'penghimpunan.cancellations.menu', 'routes' => ['penghimpunan.cancellation-requests.index']],
        'penghimpunan.pundi.index' => ['label' => 'penghimpunan.zisco.pundi.entity', 'routes' => [
            'penghimpunan.pundi.index',
            'penghimpunan.pundi.create',
            'penghimpunan.pundi.edit',
            'penghimpunan.pundi.show',
        ]],
        'penghimpunan.kotak-amal.index' => ['label' => 'penghimpunan.zisco.kotak_amal.entity', 'routes' => [
            'penghimpunan.kotak-amal.index',
            'penghimpunan.kotak-amal.create',
            'penghimpunan.kotak-amal.edit',
            'penghimpunan.kotak-amal.show',
        ]],
        'penghimpunan.pickup-schedules.index' => ['label' => 'penghimpunan.pickup_schedules.menu', 'routes' => ['penghimpunan.pickup-schedules.index']],
        'penghimpunan.verifications.index' => ['label' => 'penghimpunan.verifications.menu', 'routes' => ['penghimpunan.verifications.index']],

        'amil.index' => ['label' => 'amil.menu', 'routes' => ['amil.index', 'amil.create', 'amil.show', 'amil.edit']],
        'donatur.index' => ['label' => 'donatur.menu', 'routes' => ['donatur.index', 'donatur.create', 'donatur.show', 'donatur.edit']],
        'mustahik.index' => ['label' => 'mustahik.menu', 'routes' => ['mustahik.index', 'mustahik.create', 'mustahik.show', 'mustahik.edit']],

        'administration.audit-logs' => ['label' => 'administration.audit_logs.entity', 'routes' => ['administration.audit-logs']],

        'hr.leave-requests' => ['label' => 'hr.leave_requests.entity', 'routes' => ['hr.leave-requests']],
        'hr.leave-types' => ['label' => 'hr.leave_types.entity', 'routes' => ['hr.leave-types']],
        'hr.attendances' => ['label' => 'hr.attendances.entity', 'routes' => ['hr.attendances']],
    ],

    /*
    |--------------------------------------------------------------------------
    | Arsip Log (audit:archive)
    |--------------------------------------------------------------------------
    |
    | BR-ACT-13/14, FR-ACT-08: baris audit_logs dan user_activity_logs yang lebih
    | tua dari `retention_days` hari dipindah ke tabel `{table}_completed` oleh
    | command harian `audit:archive`, `archive_chunk_size` baris per batch (satu
    | transaction per batch: salin lalu hapus). Nilai < 1 ditolak command supaya
    | salah konfigurasi tidak memindahkan seluruh log.
    |
    */

    'retention_days' => (int) env('AUDIT_RETENTION_DAYS', 365),

    'archive_chunk_size' => (int) env('AUDIT_ARCHIVE_CHUNK_SIZE', 500),

];
