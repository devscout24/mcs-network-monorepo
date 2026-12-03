<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('api:test-collection', function () {
    $this->info('Executing MCS Network API Collection & Consistency Verification...');
    $process = new \Symfony\Component\Process\Process(['node', base_path('scripts/test_api_collection.mjs')]);
    $process->setTimeout(120);
    $process->run(function ($type, $buffer) {
        $this->output->write($buffer);
    });
    return $process->getExitCode() ?? 0;
})->purpose('Execute full API collection runner and verify 100% consistent response envelopes');

\Illuminate\Support\Facades\Schedule::command('bookings:expire-pending --minutes=30')->everyFifteenMinutes();

\Illuminate\Support\Facades\Schedule::call(function () {
    \Illuminate\Support\Facades\Cache::put('mcs:scheduler:last_heartbeat', now()->toIso8601String(), 86400);
})->everyMinute()->name('scheduler-heartbeat');

\Illuminate\Support\Facades\Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping();

