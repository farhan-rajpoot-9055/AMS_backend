<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        //$dateTime = (string) date('Y_m_d').'_'.date('H_i_s');
        //$accountBalanceFileName = base_path('storage/logs/'.$dateTime.'account_balance.txt');
        //$journalExecFileName = base_path('storage/logs/'.$dateTime.'journal_exec.txt');
        $schedule->command('account:balance')->hourly();
            //->appendOutputTo($accountBalanceFileName);
        $schedule->command('journal:execution')->everyFiveMinutes();
            //->appendOutputTo($journalExecFileName);
        //$schedule->command('demo:cron')->everyMinute();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
