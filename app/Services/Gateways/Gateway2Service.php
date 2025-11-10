<?php

namespace App\Services\Gateways;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Gateway2Service implements GatewayInterface
{
    public function process(Transaction $transaction, array $payload)
    {
        $body = [
            'valor' => (int) $payload['amount'],
            'nome' => $payload['name'],
            'email' => $payload['email'],
            'numeroCartao' => $payload['cardNumber'],
            'cvv' => $payload['cvv'],
        ];

        return Http::withHeaders([
            'Gateway-Auth-Token' => 'tk_f2198cc671b5289fa856',
            'Gateway-Auth-Secret' => '3d15e8ed6131446ea7e3456728b1211f',
        ])->post($payload['url'] . '/transacoes' , $body);
    }

    public function refund(Transaction $transaction, array $config)
    {
        try {
            $url = rtrim($config['url'], '/') . '/transacoes/reembolso';
            Log::info("🔁 [Gateway 2] Reembolsando transação {$transaction->external_id}");

            $response = Http::withHeaders([
                'Gateway-Auth-Token' => 'tk_f2198cc671b5289fa856',
                'Gateway-Auth-Secret' => '3d15e8ed6131446ea7e3456728b1211f',
            ])->post($url, ['id' => $transaction->external_id]);

            if ($response->successful()) {
                $transaction->update(['status' => 'refunded']);
                Log::info("✅ Reembolso Gateway 2 bem-sucedido");
            } else {
                Log::warning("⚠️ Falha no reembolso Gateway 2: {$response->body()}");
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::error("💥 Erro Gateway 2 refund: {$e->getMessage()}");
            throw $e;
        }
    }
}
