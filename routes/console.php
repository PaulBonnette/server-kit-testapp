<?php

use App\Models\Run;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// For server-kit's selftest: proof that the server runs the scheduler.
Schedule::call(fn () => Run::mark('scheduler'))->name('testapp:mark')->everyMinute();
