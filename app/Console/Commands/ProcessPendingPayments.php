<?php

namespace App\Console\Commands;

use App\Jobs\ProcessPaymentJob;
use App\Models\Payment;
use Illuminate\Console\Command;

class ProcessPendingPayments extends Command
{
    protected $signature = 'payments:process';
    protected $description = 'Processa todos os pagamentos pendentes na fila';

    public function handle(): void
    {
        $pendentes = Payment::where('status', 'pending')->get();

        if ($pendentes->isEmpty()) {
            $this->info('Nenhum pagamento pendente encontrado.');
            return;
        }

        foreach ($pendentes as $payment) {
            ProcessPaymentJob::dispatch($payment);
        }

        $this->info(count($pendentes) . ' pagamentos adicionados à fila.');
    }
}
