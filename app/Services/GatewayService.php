<?php

namespace App\Services;

use App\Models\Gateway;
use App\Models\Transaction;
use Illuminate\Support\Facades\Log;

class GatewayService
{
    /**
     * Processa o pagamento usando múltiplos gateways em ordem de prioridade.
     */
    public function processPayment(Transaction $transaction, array $payload)
    {
        $gateways = Gateway::where('is_active', true)
            ->orderBy('priority', 'asc')
            ->get();

        if ($gateways->isEmpty()) {
            throw new \Exception('Nenhum gateway ativo disponível.');
        }

        Log::info("Iniciando processamento da transação #{$transaction->id}");
        Log::info('Payload original: ' . json_encode($payload));

        foreach ($gateways as $gateway) {
            Log::info("➡️ Tentando gateway: {$gateway->name} (prioridade {$gateway->priority})");

            try {
                // Resolve o serviço específico do gateway
                $service = $this->resolveGateway($gateway);

                // Chama o método de processamento do gateway específico
                $response = $service->process($transaction, [
                    ...$payload,
                    'url' => $gateway->url,
                    'token' => $gateway->token,
                ]);

                // 🔍 Valida resposta
                if ($response->successful()) {
                    $data = $response->json();

                    if (isset($data['id'])) {
                        Log::info("✅ Pagamento aprovado pelo gateway {$gateway->name} (ID externo: {$data['id']})");

                        $transaction->update(['gateway_id' => $gateway->id]);

                        return $data;
                    }

                    Log::warning("⚠️ Gateway {$gateway->name} respondeu sem ID de transação: " . json_encode($data));
                } else {
                    Log::warning("❌ Gateway {$gateway->name} falhou ({$response->status()}): " . $response->body());
                }

            } catch (\Throwable $e) {
                Log::error(" Erro no gateway {$gateway->name}: {$e->getMessage()}");
                continue; // tenta o próximo gateway
            }
        }

        // Se todos falharem
        Log::error("❌ Falha em todos os gateways para a transação #{$transaction->id}");
        throw new \Exception('Todos os gateways falharam.');
    }

    public function processRefund(Transaction $transaction)
    {
        $gateway = $transaction->gateway;
        
        $service = $this->resolveGateway($gateway);

        return $service->refund($transaction, [
            'url' => $gateway->url,
            'token' => $gateway->token,
        ]);
    }

    /**
     * Retorna o serviço correspondente ao gateway.
     */
    private function resolveGateway(Gateway $gateway)
    {
        return match ($gateway->name) {
            'Gateway 1' => new \App\Services\Gateways\Gateway1Service(),
            'Gateway 2' => new \App\Services\Gateways\Gateway2Service(),
            default => throw new \Exception("Gateway {$gateway->name} não suportado."),
        };
    }
}
