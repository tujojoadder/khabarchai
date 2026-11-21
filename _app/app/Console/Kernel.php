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
        $schedule->command('payments:reconcile')->everyFiveMinutes()->runInBackground()->withoutOverlapping(120)->appendOutputTo(storage_path('logs/payment-reconciliation.log'));
        $schedule->command('orders:expire-pending')
            ->everyMinute()
            ->withoutOverlapping();
        $schedule->command('orders:mark-no-show')
            ->everyMinute()
            ->withoutOverlapping();

        // Shukrobar 1 am genarate hoba
        $schedule->command('payouts:generate')
            ->weeklyOn(5, '1:00')->timezone('Asia/Dhaka')->withoutOverlapping(); // 0	রবিবার
        // 1	সোমবার
        // 2	মঙ্গলবার
        // 3	বুধবার
        // 4	বৃহস্পতিবার
        // 5	শুক্রবার
        // 6	শনিবার
        // foodlisting status expired update
        $schedule->command('listings:expire')
            ->everyMinute()
            ->withoutOverlapping();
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
