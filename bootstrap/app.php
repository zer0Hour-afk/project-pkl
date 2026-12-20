<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;
use App\Http\Middleware\EnsureUserHasRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        if (config('siremon.backup.enabled', true)) {
            $schedule->command('siremon:backup')
                ->dailyAt(config('siremon.backup.time', '02:00'))
                ->withoutOverlapping()
                ->onOneServer();
        }

        if (config('siremon.reminders.enabled', true)) {
            $schedule->command('siremon:send-reminders')
                ->dailyAt(config('siremon.reminders.time', '08:00'))
                ->withoutOverlapping()
                ->onOneServer();
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
