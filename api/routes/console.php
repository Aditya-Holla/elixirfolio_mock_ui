<?php

use App\Jobs\Allocation\PlayersAllocationsJob;
use App\Jobs\Automation\Email\AllocationsEmailingJob;
use App\Jobs\IBGateway\CheckIbGatewaySessionTimeoutJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::job(new CheckIbGatewaySessionTimeoutJob(), 'default')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->name('ib-gateway-session-timeout-check');

Schedule::job(new AllocationsEmailingJob('weekly'), 'allocations')
    ->weeklyOn(5, '23:30')
    ->timezone('America/New_York');

Schedule::job(new AllocationsEmailingJob('monthly'), 'allocations')
    ->lastDayOfMonth('23:30')
    ->timezone('America/New_York');

Schedule::job(new AllocationsEmailingJob('quarterly'), 'allocations')
    ->dailyAt('23:30')
    ->timezone('America/New_York')
    ->when(function () {
        $now = now('America/New_York');
        return $now->isLastOfMonth() && in_array($now->month, [3, 6, 9, 12]);
    });

Schedule::job(new PlayersAllocationsJob('weekly'), 'allocations')
    ->weeklyOn(5, '23:30')
    ->timezone('America/New_York');

Schedule::job(new PlayersAllocationsJob('monthly'), 'allocations')
    ->lastDayOfMonth('23:30')
    ->timezone('America/New_York');

Schedule::job(new PlayersAllocationsJob('quarterly'), 'allocations')
    ->dailyAt('23:30')
    ->timezone('America/New_York')
    ->when(function () {
        $now = now('America/New_York');
        return $now->isLastOfMonth() && in_array($now->month, [3, 6, 9, 12]);
    });
