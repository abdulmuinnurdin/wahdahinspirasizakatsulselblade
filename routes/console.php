<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// docs/prd/feature/12-expiry-reminder.md FR-EXP-01: scan harian H-30.
Schedule::command('simpeg:expiry-reminder')->daily();

// docs/prd/feature/16-program-management.md BR-PRG-10c: ganti approver SPP yang kehilangan hak.
Schedule::command('program:sync-disbursement-approvals')->everyFifteenMinutes()->withoutOverlapping();

// msd-laravel-idempotency §6: bersihkan Idempotency-Key yang lewat TTL.
Schedule::command('idempotency:prune')->hourly();

// Store cache `database` tidak menghapus sendiri baris kedaluwarsa yang tidak dibaca lagi.
Schedule::command('cache:prune-expired')->hourly();

// docs/prd/feature/21-notification-locale-web-android.md Q9: retensi Notifikasi 365 hari.
Schedule::command('notifications:prune')->daily();

// docs/prd/feature/09-audit-trail.md FR-ACT-08: pindahkan log lewat masa simpan ke tabel _completed.
// Jam sepi, terpisah dari job harian 00:00 lain.
Schedule::command('audit:archive')->dailyAt('02:30')->withoutOverlapping();

// docs/prd/feature/22-penghimpunan-transaksi.md FR-PHM-10: ringkasan pagi Petugas Penjemputan.
Schedule::command('penghimpunan:pickup-morning-digest')
    ->dailyAt(config('pickup-digest.time'))
    ->timezone(config('pickup-digest.timezone'))
    ->withoutOverlapping();
