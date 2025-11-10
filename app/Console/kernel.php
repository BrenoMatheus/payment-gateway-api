<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Laravel\Lumen\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Os comandos Artisan disponíveis.
     *
     * @var array
     */
    protected $commands = [
        \App\Console\Commands\ProcessPendingPayments::class,
    ];

    /**
     * Defina o agendamento dos comandos.
     */
    protected function schedule(Schedule $schedule)
    {
        // Executa a cada 5 minutos
        $schedule->command('payments:process')->everyFiveMinutes();
    }

    /**
     * Registra comandos customizados, se necessário.
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');
    }

    protected $routeMiddleware = [
        // ...
        'role' => \App\Http\Middleware\RoleMiddleware::class,
    ];

}
