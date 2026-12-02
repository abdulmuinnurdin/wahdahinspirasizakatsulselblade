<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// .prd/feature/12-expiry-reminder.md FR-EXP-01: scan harian H-30.
Schedule::command('simpeg:expiry-reminder')->daily();
