<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Sync attendance every 15 minutes (or use config value)
        $schedule->command('zkteco:sync --attendance')
                 ->everyFifteenMinutes()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Sync users once a day at midnight
        $schedule->command('zkteco:sync --users')
                 ->dailyAt('00:00')
                 ->withoutOverlapping();

        // Optional: Clear device logs daily at 11:59 PM
        // $schedule->command('zkteco:sync --attendance --clear')
        //          ->dailyAt('23:59')
        //          ->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}