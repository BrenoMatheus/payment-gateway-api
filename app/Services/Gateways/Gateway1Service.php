<?php

namespace App\Services\Gateways;

use App\Models\Transaction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Gateway1Service
{
    public function process($transaction, $payload)
    {
        $url = rtrim($payload['url'], '/');

        try {
            // 1️⃣ Faz login antes da requisição de pagamento
            $loginResponse = Http::post("{$url}/login", [
                'email' => 'dev@betalent.tech',
                'token' => 'FEC9BB078BF338F464F96B48089EB498',
            ]);
            
            if (!$loginResponse->successful()) {
                Log::warning("⚠️ Falha ao autenticar no Gateway 1: {$loginResponse->body()}");
                return $loginResponse; // deixa o GatewayService tentar o próximo
            }

            $token = $loginResponse->json()['token'] ?? null;
            if (!$token) {
                Log::warning("⚠️ Gateway 1 não retornou token válido.");
                return response()->json(['error' => 'Token inválido'], 401);
            }

            // 2️⃣ Monta o payload no formato exigido
            $requestPayload = [
                'amount' => (int) floor($transaction->amount), // sem decimais
                'name' => $payload['name'] ?? 'Cliente',
                'email' => $payload['email'] ?? 'email@email.com',
                'cardNumber' => $payload['cardNumber'] ?? '',
                'cvv' => $payload['cvv'] ?? '',
            ];

            // 3️⃣ Faz a requisição autenticada com o token
            Log::info("🔑 Enviando requisição autenticada ao Gateway 1");
            return Http::withToken($token)->post("{$url}/transactions", $requestPayload);

        } catch (\Throwable $e) {
            Log::error("💥 Erro no Gateway 1: {$e->getMessage()}");
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function refund(Transaction $transaction, array $config)
    {
        try {
            $token = $this->getToken();
            $url = rtrim($config['url'], '/') . "/transactions/{$transaction->external_id}/charge_back";

            Log::info("🔁 [Gateway 1] Reembolsando transação {$transaction->external_id}");

            $response = Http::withToken($token)->post($url);

            if ($response->successful()) {
                $transaction->update(['status' => 'refunded']);
                Log::info("✅ Reembolso Gateway 1 bem-sucedido");
            } else {
                Log::warning("⚠️ Falha no reembolso Gateway 1: {$response->body()}");
            }

            return $response->json();
        } catch (\Throwable $e) {
            Log::error("💥 Erro Gateway 1 refund: {$e->getMessage()}");
            throw $e;
        }
    }

    private function getToken(): string
    {
        $response = Http::post('http://localhost:3001/login', [
            'email' => 'dev@betalent.tech',
            'token' => 'FEC9BB078BF338F464F96B48089EB498',
        ]);

        if ($response->successful()) {
            return $response->json('token');
        }

        throw new \Exception('Falha ao obter token do Gateway 1');
    }
}
