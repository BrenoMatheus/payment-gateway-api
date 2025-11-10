<?php

namespace App\Jobs;

use App\Models\Transaction;
use App\Services\GatewayService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ProcessPaymentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $transaction;
    protected $data;

    /**
     * Cria a instância do job.
     */
    public function __construct(Transaction $transaction, array $data)
    {
        $this->transaction = $transaction;
        $this->data = $data;
    }

    /**
     * Executa o job.
     */
    public function handle(GatewayService $gatewayService)
    {
        Log::info("🟡 Iniciando processamento da transação #{$this->transaction->id}");

        try {
            // Monta payload no formato esperado pelos gateways
            $payload = [
                'amount' => (int) $this->transaction->amount, // converte integer ja que o gateway esta esperando inteiro
                'name' => $this->data['name'] ?? 'Cliente',
                'email' => $this->data['email'] ?? 'sememail@teste.com',
                'cardNumber' => $this->data['cardNumber'],
                'cvv' => $this->data['cvv'],
            ];

            // Chama o serviço de gateway (ele fará as tentativas e retornará o resultado)
            $response = $gatewayService->processPayment($this->transaction, $payload);

            // Se o gateway retornou sucesso
            if (isset($response['id'])) {
                $this->transaction->update([
                    'external_id' => $response['id'],
                    'status' => 'paid',
                ]);

                Log::info("🟢 Transação #{$this->transaction->id} paga com sucesso. External ID: {$response['id']}");
            } else {
                // Caso não tenha retornado ID, consideramos como falha
                $this->transaction->update(['status' => 'failed']);
                Log::warning("🔴 Falha ao processar transação #{$this->transaction->id}. Retorno inválido do gateway.");
            }

        } catch (\Throwable $e) {
            // Tratamento de erro genérico
            Log::error("❌ Erro ao processar transação #{$this->transaction->id}: {$e->getMessage()}");

            $this->transaction->update(['status' => 'failed']);
        }
    }
}
