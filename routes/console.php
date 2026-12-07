<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bss:backup')->dailyAt('02:00');

Artisan::command('bss:expire-pencairan', function (\App\Services\PencairanService $service) {
    $count = $service->expireOverdue();
    $this->info("Kedaluwarsa pengajuan pencairan: {$count}");
})->purpose('Ubah status pengajuan pencairan Disetujui yang melewati 7 hari menjadi Kedaluwarsa');

Schedule::command('bss:expire-pencairan')->hourly();
